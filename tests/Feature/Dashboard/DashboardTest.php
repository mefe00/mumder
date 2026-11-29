<?php

use App\Enums\ApplicationStatus;
use App\Enums\FormSubmissionType;
use App\Filament\Resources\FormSubmissions\FormSubmissionResource;
use App\Filament\Resources\FormSubmissions\Pages\ListFormSubmissions;
use App\Filament\Resources\MembershipApplications\MembershipApplicationResource;
use App\Filament\Resources\MembershipApplications\Pages\ListMembershipApplications;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Widgets\DraftsWidget;
use App\Filament\Widgets\LatestActivityWidget;
use App\Filament\Widgets\NewApplicationsWidget;
use App\Filament\Widgets\UpcomingEventsWidget;
use App\Models\AlumniStory;
use App\Models\Event;
use App\Models\FormSubmission;
use App\Models\MembershipApplication;
use App\Models\Page;
use App\Models\Post;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/**
 * The stat cards of the widget, keyed by label.
 *
 * @return array<string, Stat>
 */
function applicationStats(User $user): array
{
    test()->actingAs($user);

    $instance = Livewire::test(NewApplicationsWidget::class)->instance();

    return collect((fn (): array => $this->getStats())->call($instance))
        ->keyBy(fn (Stat $stat): string => (string) $stat->getLabel())
        ->all();
}

function statUrl(Stat $stat): string
{
    return (string) $stat->getUrl();
}

// --- NewApplicationsWidget -------------------------------------------------------------------

it('hides the applications widget from the editor and shows it to the super admin', function () {
    $this->actingAs(userWithRole('editor'))
        ->get('/panel')
        ->assertOk()
        ->assertDontSeeLivewire(NewApplicationsWidget::class);

    $this->actingAs(userWithRole('super_admin', mfa: true))
        ->get('/panel')
        ->assertOk()
        ->assertSeeLivewire(NewApplicationsWidget::class);
});

it('shows only the scholarship card to the scholarship committee', function () {
    ScholarshipApplication::factory()->count(2)->create();
    MembershipApplication::factory()->create();

    $stats = applicationStats(userWithRole('burs_komisyonu', mfa: true));

    expect(array_keys($stats))->toBe(['Burs başvuruları'])
        ->and($stats['Burs başvuruları']->getValue())->toBe(2);
});

it('shows only the membership card to the membership officer', function () {
    MembershipApplication::factory()->count(3)->create();

    $stats = applicationStats(userWithRole('uyelik_sorumlusu', mfa: true));

    expect(array_keys($stats))->toBe(['Üyelik başvuruları'])
        ->and($stats['Üyelik başvuruları']->getValue())->toBe(3);
});

it('counts only new applications, per type, for the super admin', function () {
    MembershipApplication::factory()->count(2)->create();
    MembershipApplication::factory()->create(['status' => ApplicationStatus::Done]);
    ScholarshipApplication::factory()->create();
    FormSubmission::factory()->count(2)->create();
    FormSubmission::factory()->donation()->create();
    FormSubmission::factory()->donation()->create(['status' => ApplicationStatus::Rejected]);

    $stats = applicationStats(userWithRole('super_admin', mfa: true));

    expect(array_keys($stats))->toBe(['Üyelik başvuruları', 'Burs başvuruları', 'İletişim mesajları', 'Bağış taahhütleri'])
        ->and($stats['Üyelik başvuruları']->getValue())->toBe(2)
        ->and($stats['Burs başvuruları']->getValue())->toBe(1)
        ->and($stats['İletişim mesajları']->getValue())->toBe(2)
        ->and($stats['Bağış taahhütleri']->getValue())->toBe(1);
});

it('splits contact and donation cards by the form_submissions permission', function () {
    $user = userWithRole('uyelik_sorumlusu', mfa: true);
    $user->givePermissionTo('form_submissions.view_any');
    FormSubmission::factory()->create();

    $stats = applicationStats($user);

    expect(array_keys($stats))->toBe(['Üyelik başvuruları', 'İletişim mesajları', 'Bağış taahhütleri']);
});

it('links every card to the matching list filtered by status new', function () {
    $stats = applicationStats(userWithRole('super_admin', mfa: true));

    expect(statUrl($stats['Üyelik başvuruları']))->toBe(MembershipApplicationResource::getUrl('index', [
        'filters' => ['status' => ['value' => 'yeni']],
    ]))
        ->and(statUrl($stats['İletişim mesajları']))->toBe(FormSubmissionResource::getUrl('index', [
            'filters' => ['type' => ['value' => FormSubmissionType::Contact->value], 'status' => ['value' => 'yeni']],
        ]))
        ->and(statUrl($stats['Bağış taahhütleri']))->toContain('type%5D%5Bvalue%5D=bagis');
});

it('opens a list that really is filtered by the card url', function () {
    $new = MembershipApplication::factory()->create();
    $done = MembershipApplication::factory()->create(['status' => ApplicationStatus::Done]);

    $stats = applicationStats(userWithRole('super_admin', mfa: true));
    parse_str((string) parse_url(statUrl($stats['Üyelik başvuruları']), PHP_URL_QUERY), $query);

    Livewire::withQueryParams($query)
        ->test(ListMembershipApplications::class)
        ->assertCanSeeTableRecords([$new])
        ->assertCanNotSeeTableRecords([$done]);

    $contact = FormSubmission::factory()->create();
    $donation = FormSubmission::factory()->donation()->create();
    parse_str((string) parse_url(statUrl($stats['Bağış taahhütleri']), PHP_URL_QUERY), $query);

    Livewire::withQueryParams($query)
        ->test(ListFormSubmissions::class)
        ->assertCanSeeTableRecords([$donation])
        ->assertCanNotSeeTableRecords([$contact]);
});

it('shows no personal data on the application cards', function () {
    MembershipApplication::factory()->create(['first_name' => 'Gizli', 'last_name' => 'Kisiadi']);

    $this->actingAs(userWithRole('uyelik_sorumlusu', mfa: true));

    Livewire::test(NewApplicationsWidget::class)->assertDontSee(['Gizli', 'Kisiadi']);
});

it('does not run for a user without any application permission', function () {
    $this->actingAs(userWithRole('editor'));

    expect(NewApplicationsWidget::canView())->toBeFalse();
});

// --- UpcomingEventsWidget --------------------------------------------------------------------

it('lists upcoming events only, never past, draft or ended ones', function () {
    $this->actingAs(userWithRole('editor'));
    $soon = Event::factory()->published()->create(['title' => 'Yaklasan Etkinlik', 'starts_at' => now()->addDay(), 'location' => 'Ankara']);
    $past = Event::factory()->published()->create(['title' => 'Gecmis Etkinlik', 'starts_at' => now()->subDays(3)]);
    $draft = Event::factory()->create(['title' => 'Taslak Etkinlik', 'starts_at' => now()->addDays(2)]);

    Livewire::test(UpcomingEventsWidget::class)
        ->assertCanSeeTableRecords([$soon])
        ->assertCanNotSeeTableRecords([$past, $draft])
        ->assertSee('Ankara');
});

it('limits the upcoming events to five, soonest first', function () {
    $this->actingAs(userWithRole('editor'));
    $events = collect(range(1, 7))->map(fn (int $day) => Event::factory()->published()->create(['starts_at' => now()->addDays($day)]));

    Livewire::test(UpcomingEventsWidget::class)
        ->assertCanSeeTableRecords($events->take(5), inOrder: true)
        ->assertCanNotSeeTableRecords($events->skip(5));
});

it('formats the event date in Istanbul time', function () {
    $this->actingAs(userWithRole('editor'));
    Event::factory()->published()->create(['starts_at' => '2030-06-15 09:30:00']);

    Livewire::test(UpcomingEventsWidget::class)->assertSee('15.06.2030 09:30');
});

it('hides the upcoming events widget from a role without events access', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    expect(UpcomingEventsWidget::canView())->toBeFalse();
    Livewire::test(UpcomingEventsWidget::class)->assertForbidden();
});

// --- DraftsWidget ----------------------------------------------------------------------------

it('lists drafts and scheduled records of all four types, newest update first', function () {
    $this->actingAs(userWithRole('editor'));
    $post = Post::factory()->create(['title' => 'Taslak Haber', 'updated_at' => now()->subHours(4)]);
    $event = Event::factory()->scheduled()->create(['title' => 'Zamanli Etkinlik', 'updated_at' => now()->subHours(3)]);
    $page = Page::factory()->create(['title' => 'Taslak Sayfa', 'updated_at' => now()->subHours(2)]);
    $story = AlumniStory::factory()->scheduled()->create(['title' => 'Zamanli Hikaye', 'updated_at' => now()->subHour()]);
    Post::factory()->published()->create(['title' => 'Yayinda Haber']);

    $component = Livewire::test(DraftsWidget::class)
        ->assertSee(['Taslak Haber', 'Zamanli Etkinlik', 'Taslak Sayfa', 'Zamanli Hikaye'])
        ->assertDontSee('Yayinda Haber')
        ->assertSee(['Haber / Duyuru', 'Etkinlik', 'Sayfa', 'Mezun Hikâyesi', 'Taslak', 'Zamanlanmış']);

    $component->assertSeeInOrder(['Zamanli Hikaye', 'Taslak Sayfa', 'Zamanli Etkinlik', 'Taslak Haber']);

    expect($post->exists && $event->exists && $page->exists && $story->exists)->toBeTrue();
});

it('shows at most ten drafts in total', function () {
    $this->actingAs(userWithRole('editor'));
    foreach (range(1, 12) as $i) {
        Post::factory()->create(['title' => sprintf('Haber %02d', $i), 'updated_at' => now()->subMinutes(100 - $i)]);
    }

    Livewire::test(DraftsWidget::class)
        ->assertSee(['Haber 12', 'Haber 03'])
        ->assertDontSee(['Haber 02', 'Haber 01']);
});

it('links a draft row to its edit page', function () {
    $user = userWithRole('editor');
    $this->actingAs($user);
    $post = Post::factory()->create();

    Livewire::test(DraftsWidget::class)->assertSeeHtml(e(PostResource::getUrl('edit', ['record' => $post])));
});

it('shows only the types the user may view and skips trashed records', function () {
    $user = userWithRole('editor');
    $user->roles()->detach();
    $user->givePermissionTo('posts.view_any', 'posts.view');
    $this->actingAs($user);
    Post::factory()->create(['title' => 'Gorunen Haber']);
    Post::factory()->create(['title' => 'Silinmis Haber'])->delete();
    Event::factory()->create(['title' => 'Gizli Etkinlik']);

    Livewire::test(DraftsWidget::class)
        ->assertSee('Gorunen Haber')
        ->assertDontSee(['Gizli Etkinlik', 'Silinmis Haber']);
});

it('keeps the scholarship committee inside the scholarship section of pages', function () {
    $burs = Page::factory()->create(['title' => 'Burs', 'slug' => 'burs']);
    Page::factory()->create(['title' => 'Burs Programi', 'slug' => 'burs-programi', 'parent_id' => $burs->id]);
    Page::factory()->create(['title' => 'Hakkimizda Sayfasi', 'slug' => 'hakkimizda']);
    Post::factory()->create(['title' => 'Editor Haberi']);

    $this->actingAs(userWithRole('burs_komisyonu', mfa: true));

    Livewire::test(DraftsWidget::class)
        ->assertSee('Burs Programi')
        ->assertDontSee(['Hakkimizda Sayfasi', 'Editor Haberi']);
});

it('hides the drafts widget from a user without any content permission', function () {
    $this->actingAs(User::factory()->create());

    expect(DraftsWidget::canView())->toBeFalse();
    Livewire::test(DraftsWidget::class)->assertForbidden();
});

// --- LatestActivityWidget --------------------------------------------------------------------

it('lists the latest ten activities without their properties', function () {
    $admin = userWithRole('super_admin', mfa: true);
    $this->actingAs($admin);
    Activity::query()->delete();
    foreach (range(1, 12) as $i) {
        activity()->causedBy($admin)->withProperties(['secret' => "gizli-{$i}"])->event('updated')->log('updated');
    }

    $component = Livewire::test(LatestActivityWidget::class);

    $component->assertDontSee('gizli-');
    expect($component->instance()->getTableRecords())->toHaveCount(10);
});

it('shows the Turkish short name of the logged record type', function () {
    $admin = userWithRole('super_admin', mfa: true);
    $this->actingAs($admin);
    Activity::query()->delete();
    Post::factory()->create();

    Livewire::test(LatestActivityWidget::class)->assertSee('Haber / Duyuru');
});

it('shows the activity widget to the super admin only', function () {
    $this->actingAs(userWithRole('editor'))
        ->get('/panel')
        ->assertOk()
        ->assertDontSeeLivewire(LatestActivityWidget::class);

    $this->actingAs(userWithRole('super_admin', mfa: true))
        ->get('/panel')
        ->assertOk()
        ->assertSeeLivewire(LatestActivityWidget::class);

    $this->actingAs(userWithRole('editor'));
    Livewire::test(LatestActivityWidget::class)->assertForbidden();
});
