<?php

use App\Enums\ApplicationStatus;
use App\Filament\Concerns\ApplicationTableParts;
use App\Filament\Exports\FormSubmissionExporter;
use App\Filament\Pages\Settings\RetentionSettings as RetentionSettingsPage;
use App\Filament\Resources\FormSubmissions\Pages\ListFormSubmissions;
use App\Http\Controllers\PrivateMediaController;
use App\Models\FormSubmission;
use App\Models\Person;
use App\Models\User;
use App\Settings\RetentionSettings;
use Filament\Actions\Exports\Models\Export;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * A private file owned by a person record (the people policy decides who may open it).
 */
function privateFile(): Media
{
    Storage::fake('local');

    $person = Person::factory()->create();

    return $person->addMediaFromString('gizli belge')
        ->usingFileName('belge.txt')
        ->toMediaCollection('photo', 'local');
}

it('rejects an unsigned private-media request', function () {
    $media = privateFile();

    $this->actingAs(userWithRole('editor'))
        ->get(route('private-media', ['media' => $media->getKey()]))
        ->assertForbidden();
});

it('rejects a tampered or expired signature', function () {
    $media = privateFile();
    $editor = userWithRole('editor');

    $this->actingAs($editor)->get(PrivateMediaController::urlFor($media).'x')->assertForbidden();

    $expired = URL::temporarySignedRoute('private-media', now()->subMinute(), ['media' => $media->getKey()]);
    $this->get($expired)->assertForbidden();
});

it('rejects a signed request when the policy denies the owning record', function () {
    $media = privateFile();
    $nobody = User::factory()->create();

    $this->actingAs($nobody)->get(PrivateMediaController::urlFor($media))->assertForbidden();
    expect(Activity::query()->where('description', 'downloaded')->exists())->toBeFalse();
});

it('streams the file as a private attachment and logs the download', function () {
    $media = privateFile();
    $editor = userWithRole('editor');

    $response = $this->actingAs($editor)->get(PrivateMediaController::urlFor($media));

    $response->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertDownload('belge.txt');

    expect($response->headers->get('Cache-Control'))->toContain('private')->toContain('no-store')
        ->and($response->headers->get('Content-Disposition'))->toContain('attachment');

    $log = Activity::query()->where('description', 'downloaded')->sole();

    expect($log->causer?->is($editor))->toBeTrue()
        ->and($log->subject?->is($media->model))->toBeTrue()
        ->and($log->properties->all())->toBe(['media_id' => $media->getKey(), 'collection_name' => 'photo'])
        ->and(json_encode($log->properties))->not->toContain('belge');
});

it('refuses a signed link to a deactivated user', function () {
    $media = privateFile();
    $inactive = userWithRole('editor', ['is_active' => false]);

    $this->actingAs($inactive)->get(PrivateMediaController::urlFor($media))->assertForbidden();
});

it('refuses a signed link to a user who needs MFA but has not set it up', function () {
    $media = privateFile();
    $reader = userWithRole('editor');
    $reader->givePermissionTo('form_submissions.view_any');
    $reader->givePermissionTo('people.view');

    expect($reader->requiresMultiFactor())->toBeTrue();

    $this->actingAs($reader)->get(PrivateMediaController::urlFor($media))->assertForbidden();

    $reader->forceFill(['app_authentication_secret' => 'JBSWY3DPEHPK3PXP'])->save();

    $this->actingAs($reader->fresh())->get(PrivateMediaController::urlFor($media))->assertOk();
});

it('serves a super admin who has MFA set up', function () {
    $media = privateFile();

    $this->actingAs(userWithRole('super_admin', mfa: true))->get(PrivateMediaController::urlFor($media))->assertOk();
});

it('answers 404 for a signed request to a file that is gone', function () {
    $media = privateFile();
    Storage::disk('local')->deleteDirectory((string) $media->getKey());

    $this->actingAs(userWithRole('editor'))->get(PrivateMediaController::urlFor($media))->assertNotFound();
});

it('lists only active users who may list the resource as assignees', function () {
    $granted = userWithRole('editor');
    $granted->givePermissionTo('form_submissions.view_any');
    $inactive = userWithRole('editor', ['is_active' => false]);
    $inactive->givePermissionTo('form_submissions.view_any');
    $without = userWithRole('editor');
    $admin = userWithRole('super_admin');

    $options = ApplicationTableParts::assigneeOptions('form_submissions');

    expect($options)->toHaveKeys([$granted->id, $admin->id])
        ->not->toHaveKey($inactive->id)
        ->not->toHaveKey($without->id);
});

it('changes status, assignee and note from the list actions', function () {
    $submission = FormSubmission::factory()->create();
    $admin = userWithRole('super_admin', mfa: true);
    $assignee = userWithRole('editor');
    $assignee->givePermissionTo('form_submissions.view_any');

    Livewire::actingAs($admin)->test(ListFormSubmissions::class)
        ->callAction(TestAction::make('changeStatus')->table($submission), ['status' => ApplicationStatus::InProgress->value])
        ->assertHasNoFormErrors()
        ->callAction(TestAction::make('assign')->table($submission), ['assigned_to' => $assignee->id])
        ->callAction(TestAction::make('internalNote')->table($submission), ['internal_note' => 'Dosya eksik']);

    $submission->refresh();

    expect($submission->status)->toBe(ApplicationStatus::InProgress)
        ->and($submission->assigned_to)->toBe($assignee->id)
        ->and($submission->internal_note)->toBe('Dosya eksik');
});

it('keeps the handling actions from users without the update permission', function () {
    $submission = FormSubmission::factory()->create();
    $reader = userWithRole('editor', mfa: true);
    $reader->givePermissionTo(['form_submissions.view_any', 'form_submissions.view']);

    Livewire::actingAs($reader)->test(ListFormSubmissions::class)
        ->assertTableActionHidden('changeStatus', $submission)
        ->assertTableActionHidden('assign', $submission)
        ->assertTableActionHidden('internalNote', $submission);
});

it('filters by status, assignee, date range and "mine"', function () {
    $admin = userWithRole('super_admin', mfa: true);
    $mine = FormSubmission::factory()->create(['assigned_to' => $admin->id]);
    $inProgress = FormSubmission::factory()->create(['status' => ApplicationStatus::InProgress]);
    $old = FormSubmission::factory()->create();
    $old->forceFill(['created_at' => now()->subMonths(3)])->saveQuietly();

    Livewire::actingAs($admin)->test(ListFormSubmissions::class)
        ->filterTable('status', ApplicationStatus::InProgress->value)
        ->assertCanSeeTableRecords([$inProgress])
        ->assertCanNotSeeTableRecords([$mine, $old])
        ->resetTableFilters()
        ->filterTable('mine', true)
        ->assertCanSeeTableRecords([$mine])
        ->assertCanNotSeeTableRecords([$inProgress, $old])
        ->resetTableFilters()
        ->filterTable('assigned_to', $admin->id)
        ->assertCanSeeTableRecords([$mine])
        ->assertCanNotSeeTableRecords([$inProgress])
        ->resetTableFilters()
        ->filterTable('created_between', ['from' => now()->subWeek()->toDateString(), 'until' => null])
        ->assertCanSeeTableRecords([$mine, $inProgress])
        ->assertCanNotSeeTableRecords([$old]);
});

it('shows the retention end in the list', function () {
    $submission = FormSubmission::factory()->create();
    $submission->forceFill(['retention_until' => '2031-05-17'])->save();

    Livewire::actingAs(userWithRole('super_admin', mfa: true))->test(ListFormSubmissions::class)
        ->assertSee('17.05.2031')
        ->assertCanSeeTableRecords([$submission]);
});

it('keeps the retention settings page for the super admin', function () {
    $this->actingAs(userWithRole('editor'))->get('/panel/settings/retention')->assertForbidden();
    $this->actingAs(userWithRole('super_admin', mfa: true))->get('/panel/settings/retention')->assertOk();
});

it('saves retention periods and rejects nonsense', function () {
    $admin = userWithRole('super_admin', mfa: true);

    Livewire::actingAs($admin)->test(RetentionSettingsPage::class)
        ->fillForm(['contact_days' => 0, 'donation_days' => 'çok'])
        ->call('save')
        ->assertHasFormErrors(['contact_days', 'donation_days']);

    Livewire::test(RetentionSettingsPage::class)
        ->fillForm(['contact_days' => 365, 'donation_days' => 730, 'membership_days' => null, 'scholarship_days' => null])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(RetentionSettings::days('contact'))->toBe(365)
        ->and(RetentionSettings::days('donation'))->toBe(730)
        ->and(RetentionSettings::days('membership'))->toBeNull()
        ->and(RetentionSettings::days('scholarship'))->toBeNull();
});

it('ships with no retention period decided', function () {
    $settings = app(RetentionSettings::class);

    expect($settings->contact_days)->toBeNull()
        ->and($settings->donation_days)->toBeNull()
        ->and($settings->membership_days)->toBeNull()
        ->and($settings->scholarship_days)->toBeNull();
});

it('does not serve a signed private-media link to a guest', function () {
    $media = privateFile();
    $url = PrivateMediaController::urlFor($media);

    auth()->logout();

    $this->get($url)->assertRedirect();
});

it('prunes exports older than the given days together with their files', function () {
    Storage::fake('local');
    $user = userWithRole('super_admin');

    $make = function (int $daysOld) use ($user): Export {
        $export = new Export;
        $export->user()->associate($user);
        $export->exporter = FormSubmissionExporter::class;
        $export->file_disk = 'local';
        $export->file_name = 'x';
        $export->total_rows = 1;
        $export->save();
        $export->forceFill(['created_at' => now()->subDays($daysOld)])->saveQuietly();
        Storage::disk('local')->put($export->getFileDirectory().'/0000000000000001.csv', 'kisisel veri');

        return $export;
    };

    $old = $make(8);
    $fresh = $make(2);

    $this->artisan('mumder:prune-exports')->expectsOutput('1 dışa aktarım silindi.')->assertSuccessful();

    expect(Export::query()->pluck('id')->all())->toBe([$fresh->id])
        ->and(Storage::disk('local')->exists($old->getFileDirectory().'/0000000000000001.csv'))->toBeFalse()
        ->and(Storage::disk('local')->exists($fresh->getFileDirectory().'/0000000000000001.csv'))->toBeTrue();

    $this->artisan('mumder:prune-exports', ['--days' => 1])->expectsOutput('1 dışa aktarım silindi.');
    $this->artisan('mumder:prune-exports', ['--days' => 0])->assertFailed();
});
