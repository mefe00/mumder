<?php

use App\Filament\Resources\MembershipApplications\Pages\ListMembershipApplications;
use App\Filament\Resources\ScholarshipApplications\Pages\ListScholarshipApplications;
use App\Http\Controllers\PrivateMediaController;
use App\Models\MembershipApplication;
use App\Models\ScholarshipApplication;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

it('gives the scholarship committee a 403 on membership applications', function () {
    $application = MembershipApplication::factory()->create();

    $this->actingAs(userWithRole('burs_komisyonu', mfa: true))
        ->get("/panel/membership-applications/{$application->id}/edit")->assertForbidden();
    $this->get('/panel/membership-applications')->assertForbidden();
    $this->get("/panel/membership-applications/{$application->id}")->assertForbidden();
});

it('gives the membership officer a 403 on scholarship applications', function () {
    $application = ScholarshipApplication::factory()->create();

    $this->actingAs(userWithRole('uyelik_sorumlusu', mfa: true))->get('/panel/scholarship-applications')->assertForbidden();
    $this->get("/panel/scholarship-applications/{$application->id}")->assertForbidden();
    $this->get("/panel/scholarship-applications/{$application->id}/edit")->assertForbidden();
});

it('keeps the viewer and the editor out of both lists', function () {
    $membership = MembershipApplication::factory()->create();
    $scholarship = ScholarshipApplication::factory()->create();

    foreach (['izleyici', 'editor'] as $role) {
        $this->actingAs(userWithRole($role));
        $this->get('/panel/membership-applications')->assertForbidden();
        $this->get('/panel/scholarship-applications')->assertForbidden();
        $this->get("/panel/membership-applications/{$membership->id}")->assertForbidden();
        $this->get("/panel/scholarship-applications/{$scholarship->id}")->assertForbidden();
    }
});

it('lets each role open its own list and the super admin both', function () {
    MembershipApplication::factory()->create();
    ScholarshipApplication::factory()->create();

    $this->actingAs(userWithRole('uyelik_sorumlusu', mfa: true))->get('/panel/membership-applications')->assertOk();
    $this->actingAs(userWithRole('burs_komisyonu', mfa: true))->get('/panel/scholarship-applications')->assertOk();

    $this->actingAs(userWithRole('super_admin', mfa: true))->get('/panel/membership-applications')->assertOk();
    $this->get('/panel/scholarship-applications')->assertOk();
});

it('demands MFA from application readers', function () {
    $this->actingAs(userWithRole('burs_komisyonu'))->get('/panel/scholarship-applications')->assertRedirect();
    $this->actingAs(userWithRole('uyelik_sorumlusu'))->get('/panel/membership-applications')->assertRedirect();
});

it('writes an activity log entry when the committee uses reveal', function () {
    $application = ScholarshipApplication::factory()->create(['national_id' => '11122233344']);
    $committee = userWithRole('burs_komisyonu', mfa: true);

    $component = Livewire::actingAs($committee)->test(ListScholarshipApplications::class)
        ->mountAction(TestAction::make('reveal')->table($application));

    expect($component->instance()->getMountedAction()->getModalContent()->toHtml())->toContain('11122233344');

    $log = Activity::query()->where('description', 'revealed')->sole();

    expect($log->causer?->is($committee))->toBeTrue()
        ->and($log->subject?->is($application))->toBeTrue()
        ->and($log->properties['fields'])->toContain('national_id');
});

it('writes no log and shows nothing when reveal is forced without the view permission', function () {
    $application = MembershipApplication::factory()->create(['national_id' => '12345678901']);
    $listOnly = userWithRole('editor', mfa: true);
    $listOnly->givePermissionTo('membership_applications.view_any');

    // Bypass the test helper (it refuses hidden actions) and post the mount call a hand-made request would send.
    $component = Livewire::actingAs($listOnly)->test(ListMembershipApplications::class)
        ->call('mountAction', 'reveal', [], ['table' => true, 'recordKey' => (string) $application->getKey()]);

    expect($component->instance()->getMountedAction())->toBeNull()
        ->and(Activity::query()->where('description', 'revealed')->exists())->toBeFalse();
});

/**
 * @return array{0: Media, 1: ScholarshipApplication}
 */
function scholarshipDocument(): array
{
    Storage::fake('local');
    $application = ScholarshipApplication::factory()->create();
    $media = $application->addMediaFromString("%PDF-1.4\n%%EOF\n")->usingFileName('belge.pdf')->toMediaCollection('documents');

    return [$media, $application];
}

it('rejects an unsigned document download', function () {
    [$media] = scholarshipDocument();

    $this->actingAs(userWithRole('burs_komisyonu', mfa: true))
        ->get(route('private-media', ['media' => $media->getKey()]))
        ->assertForbidden();
});

it('rejects an expired signed document download', function () {
    [$media] = scholarshipDocument();

    $expired = URL::temporarySignedRoute('private-media', now()->subMinute(), ['media' => $media->getKey()]);

    $this->actingAs(userWithRole('burs_komisyonu', mfa: true))->get($expired)->assertForbidden();
});

it('rejects a signed document download for users without access to scholarship applications', function () {
    [$media] = scholarshipDocument();
    $url = PrivateMediaController::urlFor($media);

    foreach (['uyelik_sorumlusu', 'izleyici', 'editor'] as $role) {
        $this->actingAs(userWithRole($role, mfa: true))->get($url)->assertForbidden();
    }

    expect(Activity::query()->where('description', 'downloaded')->exists())->toBeFalse();

    $this->actingAs(userWithRole('burs_komisyonu', mfa: true))->get($url)->assertOk();
});
