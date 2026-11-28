<?php

use App\Enums\PublishStatus;
use App\Filament\Resources\Events\Pages\CreateEvent;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\Events\Pages\ListEvents;
use App\Models\Event;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RolesSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

function validEventData(array $overrides = []): array
{
    return [
        'title' => 'Yıllık mezunlar buluşması',
        'body' => '<p>Etkinlik ayrıntıları.</p>',
        'starts_at' => '2026-12-20 18:00:00',
        ...$overrides,
    ];
}

it('lets the editor manage and the viewer only read events', function () {
    $event = Event::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(ListEvents::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$event])
        ->assertActionVisible('create');

    $viewer = userWithRole('izleyici');
    Livewire::actingAs($viewer)->test(ListEvents::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$event])
        ->assertActionHidden('create');

    $this->actingAs($viewer)->get('/panel/events/create')->assertForbidden();
    $this->actingAs($viewer)->get("/panel/events/{$event->id}/edit")->assertForbidden();
    $this->actingAs($viewer)->get("/panel/events/{$event->id}")->assertOk();
});

it('validates the required event fields', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateEvent::class)
        ->fillForm(['title' => null, 'body' => null, 'starts_at' => null])
        ->call('create')
        ->assertHasFormErrors(['title' => 'required', 'body', 'starts_at' => 'required']);
});

it('creates an event and fills the slug automatically', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateEvent::class)
        ->fillForm(validEventData(['slug' => null]))
        ->call('create')
        ->assertHasNoFormErrors();

    $event = Event::query()->firstOrFail();

    expect($event->slug)->toBe('yillik-mezunlar-bulusmasi')
        ->and($event->status)->toBe(PublishStatus::Draft)
        ->and($event->ends_at)->toBeNull();
});

it('rejects an end time before the start time in the form', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateEvent::class)
        ->fillForm(validEventData(['ends_at' => '2026-12-20 17:00:00']))
        ->call('create')
        ->assertHasFormErrors(['ends_at'])
        ->assertSee('Bitiş zamanı başlangıç zamanından önce olamaz.');

    expect(Event::query()->count())->toBe(0);

    Livewire::actingAs(userWithRole('editor'))->test(CreateEvent::class)
        ->fillForm(validEventData(['ends_at' => '2026-12-20 18:00:00']))
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Event::query()->count())->toBe(1);
});

it('rejects an end time before the start time on the model', function () {
    expect(fn () => Event::factory()->create([
        'starts_at' => '2026-12-20 18:00:00',
        'ends_at' => '2026-12-20 17:59:59',
    ]))->toThrow(ValidationException::class);

    $event = Event::factory()->create(['starts_at' => '2026-12-20 18:00:00', 'ends_at' => null]);
    expect($event->exists)->toBeTrue();

    expect(fn () => $event->update(['ends_at' => '2026-12-19 10:00:00']))->toThrow(ValidationException::class);
    expect(Event::factory()->create(['starts_at' => '2026-12-20 18:00:00', 'ends_at' => '2026-12-20 18:00:00'])->exists)->toBeTrue();
});

it('limits the summary to 300 characters', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateEvent::class)
        ->fillForm(validEventData(['summary' => str_repeat('a', 301)]))
        ->call('create')
        ->assertHasFormErrors(['summary' => 'max']);
});

it('rejects unsafe map and registration urls', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateEvent::class)
        ->fillForm(validEventData(['map_url' => 'javascript:alert(1)', 'registration_url' => 'data:text/html,x']))
        ->call('create')
        ->assertHasFormErrors(['map_url', 'registration_url']);

    Livewire::actingAs(userWithRole('editor'))->test(CreateEvent::class)
        ->fillForm(validEventData(['map_url' => 'https://maps.example.org/x', 'registration_url' => 'https://ornek.org/kayit']))
        ->call('create')
        ->assertHasNoFormErrors();

    $event = Event::query()->firstOrFail();
    expect($event->map_url)->toBe('https://maps.example.org/x')
        ->and($event->registration_url)->toBe('https://ornek.org/kayit');
});

it('cleans unsafe urls assigned directly to the model', function () {
    $event = Event::factory()->create(['map_url' => 'javascript:alert(1)']);

    expect($event->fresh()->map_url)->toBeNull();
});

it('never stores script tags from the rich text body', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateEvent::class)
        ->fillForm(validEventData(['body' => '<p>Merhaba</p><script>alert(1)</script><img src=x onerror=alert(1)>']))
        ->call('create')
        ->assertHasNoFormErrors();

    $body = Event::query()->firstOrFail()->body;

    expect($body)->toContain('Merhaba')
        ->and($body)->not->toContain('<script')
        ->and($body)->not->toContain('onerror');
});

it('keeps the duplicate marker out of mass assignment', function () {
    $original = Event::factory()->create();
    $event = Event::create(validEventData(['possible_duplicate_of_id' => $original->id]));

    expect($event->fresh()->possible_duplicate_of_id)->toBeNull();
});

it('shows an ongoing event (started, not yet ended) as upcoming', function () {
    $this->travelTo(Carbon::parse('2026-12-10 12:00', 'Europe/Istanbul'));

    $ongoing = Event::factory()->published()->create(['starts_at' => now()->subDay(), 'ends_at' => now()->addDay()]);

    expect(Event::upcoming()->pluck('id')->all())->toBe([$ongoing->id])
        ->and(Event::past()->count())->toBe(0);
});

it('falls back to the start time when there is no end time', function () {
    $this->travelTo(Carbon::parse('2026-12-10 12:00', 'Europe/Istanbul'));

    $future = Event::factory()->published()->create(['starts_at' => now()->addHour(), 'ends_at' => null]);
    $past = Event::factory()->published()->create(['starts_at' => now()->subHour(), 'ends_at' => null]);

    expect(Event::upcoming()->pluck('id')->all())->toBe([$future->id])
        ->and(Event::past()->pluck('id')->all())->toBe([$past->id]);
});

it('treats the exact end moment as still upcoming and one second later as past', function () {
    $this->travelTo(Carbon::parse('2026-12-10 12:00:00', 'Europe/Istanbul'));

    $event = Event::factory()->published()->create([
        'starts_at' => Carbon::parse('2026-12-10 09:00:00', 'Europe/Istanbul'),
        'ends_at' => Carbon::parse('2026-12-10 12:00:00', 'Europe/Istanbul'),
    ]);

    expect(Event::upcoming()->pluck('id')->all())->toBe([$event->id])
        ->and(Event::past()->count())->toBe(0);

    $this->travelTo(Carbon::parse('2026-12-10 12:00:01', 'Europe/Istanbul'));

    expect(Event::upcoming()->count())->toBe(0)
        ->and(Event::past()->pluck('id')->all())->toBe([$event->id]);
});

it('orders upcoming events ascending and past events descending, published only', function () {
    $this->travelTo(Carbon::parse('2026-12-10 12:00', 'Europe/Istanbul'));

    $later = Event::factory()->published()->create(['starts_at' => now()->addDays(10)]);
    $sooner = Event::factory()->published()->create(['starts_at' => now()->addDays(2)]);
    $olderPast = Event::factory()->published()->create(['starts_at' => now()->subDays(20)]);
    $newerPast = Event::factory()->published()->create(['starts_at' => now()->subDays(3)]);
    Event::factory()->create(['starts_at' => now()->addDay()]);
    Event::factory()->create(['starts_at' => now()->subDay()]);
    Event::factory()->scheduled()->create(['starts_at' => now()->addDay()]);

    expect(Event::upcoming()->pluck('id')->all())->toBe([$sooner->id, $later->id])
        ->and(Event::past()->pluck('id')->all())->toBe([$newerPast->id, $olderPast->id]);
});

it('filters the list by upcoming or past and shows the badge', function () {
    $this->travelTo(Carbon::parse('2026-12-10 12:00', 'Europe/Istanbul'));

    $upcoming = Event::factory()->create(['starts_at' => now()->addDays(2)]);
    $past = Event::factory()->create(['starts_at' => now()->subDays(2)]);
    $ongoing = Event::factory()->create(['starts_at' => now()->subDay(), 'ends_at' => now()->addDay()]);

    $component = Livewire::actingAs(userWithRole('editor'))->test(ListEvents::class)
        ->assertSee('Yaklaşan')
        ->assertSee('Geçmiş');

    $component->filterTable('upcoming', true)
        ->assertCanSeeTableRecords([$upcoming, $ongoing])
        ->assertCanNotSeeTableRecords([$past]);

    $component->filterTable('upcoming', false)
        ->assertCanSeeTableRecords([$past])
        ->assertCanNotSeeTableRecords([$upcoming, $ongoing]);
});

it('filters by publish status', function () {
    $this->travelTo(Carbon::parse('2026-12-10 12:00', 'Europe/Istanbul'));

    $published = Event::factory()->published()->create();
    $draft = Event::factory()->create();
    $scheduled = Event::factory()->scheduled()->create();

    $component = Livewire::actingAs(userWithRole('editor'))->test(ListEvents::class);

    $component->filterTable('status', 'published')
        ->assertCanSeeTableRecords([$published])
        ->assertCanNotSeeTableRecords([$draft, $scheduled]);

    $component->filterTable('status', 'scheduled')
        ->assertCanSeeTableRecords([$scheduled])
        ->assertCanNotSeeTableRecords([$published, $draft]);

    $component->filterTable('status', 'draft')
        ->assertCanSeeTableRecords([$draft])
        ->assertCanNotSeeTableRecords([$published, $scheduled]);
});

it('lists only possible duplicates with the duplicate filter', function () {
    $original = Event::factory()->create();
    $duplicate = Event::factory()->create();
    $duplicate->forceFill(['possible_duplicate_of_id' => $original->id])->save();

    Livewire::actingAs(userWithRole('editor'))->test(ListEvents::class)
        ->filterTable('possible_duplicate', true)
        ->assertCanSeeTableRecords([$duplicate])
        ->assertCanNotSeeTableRecords([$original]);
});

it('searches events by title', function () {
    $match = Event::factory()->create(['title' => 'Mezuniyet töreni']);
    $other = Event::factory()->create(['title' => 'Bambaşka']);

    Livewire::actingAs(userWithRole('editor'))->test(ListEvents::class)
        ->searchTable('Mezuniyet')
        ->assertCanSeeTableRecords([$match])
        ->assertCanNotSeeTableRecords([$other]);
});

it('deletes to the trash and restores', function () {
    $event = Event::factory()->create();
    $component = Livewire::actingAs(userWithRole('editor'))->test(ListEvents::class);

    $component->callAction(TestAction::make('delete')->table($event));
    expect(Event::query()->count())->toBe(0)->and(Event::onlyTrashed()->count())->toBe(1);

    $component->assertCanNotSeeTableRecords([$event])
        ->filterTable('trashed', false)
        ->assertCanSeeTableRecords([$event])
        ->callAction(TestAction::make('restore')->table($event));

    expect(Event::query()->count())->toBe(1);
});

it('lets bulk actions publish and revert to draft', function () {
    $a = Event::factory()->create();
    $b = Event::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(ListEvents::class)
        ->selectTableRecords([$a->id, $b->id])
        ->callAction(TestAction::make('publish')->table()->bulk());

    expect($a->fresh()->status)->toBe(PublishStatus::Published)
        ->and($b->fresh()->published_at)->not->toBeNull();

    Livewire::actingAs(userWithRole('editor'))->test(ListEvents::class)
        ->selectTableRecords([$a->id, $b->id])
        ->callAction(TestAction::make('unpublish')->table()->bulk());

    expect($a->fresh()->status)->toBe(PublishStatus::Draft);
});

it('hides the bulk publish actions without the publish permission', function () {
    $this->seed(RolesSeeder::class);
    $user = User::factory()->create();
    $user->givePermissionTo(['events.view_any', 'events.view', 'events.update', 'events.delete']);
    $event = Event::factory()->create();

    Livewire::actingAs($user)->test(ListEvents::class)
        ->selectTableRecords([$event->id])
        ->assertActionHidden(TestAction::make('publish')->table()->bulk())
        ->assertActionHidden(TestAction::make('unpublish')->table()->bulk());
});

it('edits an existing event', function () {
    $event = Event::factory()->create(['title' => 'Eski başlık']);

    Livewire::actingAs(userWithRole('editor'))->test(EditEvent::class, ['record' => $event->id])
        ->fillForm(['title' => 'Yeni başlık'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($event->fresh()->title)->toBe('Yeni başlık');
});
