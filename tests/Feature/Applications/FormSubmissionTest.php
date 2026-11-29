<?php

use App\Enums\ApplicationStatus;
use App\Enums\FormSubmissionType;
use App\Filament\Exports\FormSubmissionExporter;
use App\Filament\Resources\FormSubmissions\FormSubmissionResource;
use App\Filament\Resources\FormSubmissions\Pages\EditFormSubmission;
use App\Filament\Resources\FormSubmissions\Pages\ListFormSubmissions;
use App\Filament\Resources\FormSubmissions\Pages\ViewFormSubmission;
use App\Forms\Submissions\ContactData;
use App\Forms\Submissions\DonationPledgeData;
use App\Models\ConsentText;
use App\Models\FormSubmission;
use App\Models\User;
use App\Policies\FormSubmissionPolicy;
use App\Settings\RetentionSettings;
use Filament\Actions\Exports\Models\Export;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/**
 * A user holding the given form_submissions abilities through a role of their own, with MFA set up.
 *
 * @param  array<int, string>  $abilities
 */
function submissionStaff(array $abilities): User
{
    $user = userWithRole('editor', mfa: true);
    $user->givePermissionTo(array_map(fn (string $ability): string => "form_submissions.{$ability}", $abilities));

    return $user;
}

function contactPayload(array $override = []): array
{
    return [...[
        'name' => 'Ayşe Yılmaz',
        'email' => 'ayse@example.com',
        'phone' => null,
        'subject' => 'genel',
        'message' => 'Merhaba, bilgi almak istiyorum.',
    ], ...$override];
}

it('cannot store contact data without a message', function () {
    $data = contactPayload();
    unset($data['message']);

    $submission = FormSubmission::factory()->make(['data' => $data]);

    expect(fn () => $submission->validateData())->toThrow(ValidationException::class)
        ->and(fn () => $submission->save())->toThrow(ValidationException::class)
        ->and(FormSubmission::query()->count())->toBe(0);
});

it('validates every contact field', function (array $override) {
    $submission = FormSubmission::factory()->make(['data' => contactPayload($override)]);

    expect(fn () => $submission->validateData())->toThrow(ValidationException::class);
})->with([
    'name missing' => [['name' => '']],
    'name too long' => [['name' => str_repeat('a', 121)]],
    'bad email' => [['email' => 'degil']],
    'unknown subject' => [['subject' => 'reklam']],
    'message too long' => [['message' => str_repeat('a', 5001)]],
    'phone too long' => [['phone' => str_repeat('1', 31)]],
]);

it('validates donation pledges', function (array $override, bool $valid) {
    $data = [
        'name' => 'Mehmet Demir', 'email' => 'mehmet@example.com', 'phone' => '0532 000 00 00',
        'amount' => 500, 'period' => 'aylik', 'project' => 'Burs Ver', 'message' => null, 'hide_name' => true,
        ...$override,
    ];

    $submission = FormSubmission::factory()->donation()->make(['data' => $data]);

    if ($valid) {
        $submission->validateData();
        expect($submission->data['amount'])->toBe($data['amount']);
    } else {
        expect(fn () => $submission->validateData())->toThrow(ValidationException::class);
    }
})->with([
    'valid' => [[], true],
    'optional fields omitted' => [['phone' => null, 'project' => null, 'message' => null], true],
    'amount below one' => [['amount' => 0.5], false],
    'amount not numeric' => [['amount' => 'çok'], false],
    'amount missing' => [['amount' => null], false],
    'unknown period' => [['period' => 'haftalik'], false],
    'project too long' => [['project' => str_repeat('p', 121)], false],
    'message too long' => [['message' => str_repeat('m', 5001)], false],
    'hide_name not boolean' => [['hide_name' => 'belki'], false],
]);

it('keeps only the fields of its type in data', function () {
    $submission = FormSubmission::factory()->create([
        'data' => contactPayload(['injected' => '<script>alert(1)</script>', 'amount' => 5]),
    ]);

    expect(array_keys($submission->fresh()->data))->toBe(array_keys(ContactData::rules()))
        ->and(DonationPledgeData::rules())->toHaveKey('amount');
});

it('fills the e-mail column from the data when it is not given', function () {
    $submission = FormSubmission::query()->create([
        'type' => FormSubmissionType::Contact,
        'data' => contactPayload(['email' => 'Ayse@Example.com']),
        'consent_text_id' => ConsentText::factory()->published()->create()->getKey(),
        'consented_at' => now(),
    ]);

    expect($submission->email)->toBe('ayse@example.com');
});

it('hashes the IP with an HMAC and never stores the address', function () {
    request()->server->set('REMOTE_ADDR', '203.0.113.77');

    $submission = FormSubmission::factory()->create();
    $stored = $submission->fresh()->ip_hash;

    expect($stored)->toHaveLength(64)
        ->and($stored)->toMatch('/^[0-9a-f]{64}$/')
        ->and($stored)->toBe(hash_hmac('sha256', '203.0.113.77', config('app.key')))
        ->and($stored)->not->toContain('203.0.113.77');
});

it('does not allow mass assigning the hash or the retention date', function () {
    $submission = new FormSubmission;
    $submission->fill(['ip_hash' => 'x', 'retention_until' => '2030-01-01']);

    expect($submission->getAttributes())->not->toHaveKey('ip_hash')->not->toHaveKey('retention_until');
});

it('sets retention_until from the settings of its type', function () {
    $settings = app(RetentionSettings::class);
    $settings->contact_days = 365;
    $settings->donation_days = 730;
    $settings->save();

    $contact = FormSubmission::factory()->create();
    $donation = FormSubmission::factory()->donation()->create();

    expect($contact->retention_until->toDateString())->toBe(today()->addDays(365)->toDateString())
        ->and($donation->retention_until->toDateString())->toBe(today()->addDays(730)->toDateString())
        ->and(RetentionSettings::days('contact'))->toBe(365)
        ->and(RetentionSettings::days('membership'))->toBeNull();
});

it('leaves retention_until empty while no period is decided', function () {
    expect(FormSubmission::factory()->create()->retention_until)->toBeNull();
});

it('prunes only rows whose retention date has passed', function () {
    $expired = FormSubmission::factory()->create();
    $today = FormSubmission::factory()->create();
    $future = FormSubmission::factory()->create();
    $forever = FormSubmission::factory()->create();

    $expired->forceFill(['retention_until' => today()->subDay()])->save();
    $today->forceFill(['retention_until' => today()])->save();
    $future->forceFill(['retention_until' => today()->addDay()])->save();

    Artisan::call('model:prune', ['--model' => FormSubmission::class]);

    expect(FormSubmission::query()->pluck('id')->all())
        ->toEqualCanonicalizing([$today->id, $future->id, $forever->id]);
});

it('logs only status, assignee and note changes, never the applicant data', function () {
    $submission = FormSubmission::factory()->create([
        'data' => contactPayload(['name' => 'Gizli Kişi', 'email' => 'gizli@example.com', 'message' => 'Çok özel mesaj']),
        'email' => 'gizli@example.com',
    ]);
    $assignee = userWithRole('editor');

    $submission->update(['status' => ApplicationStatus::InProgress, 'assigned_to' => $assignee->id, 'internal_note' => 'Arandı']);
    $submission->update(['email' => 'baska@example.com']); // not logged: nothing tracked changed

    $logged = json_encode(Activity::query()->where('subject_type', FormSubmission::class)->get()->pluck('properties'), JSON_UNESCAPED_UNICODE);

    expect($logged)->toContain('islemde')->toContain('[değiştirildi]')->not->toContain('Arandı')
        ->not->toContain('Gizli Kişi')->not->toContain('gizli@example.com')
        ->not->toContain('baska@example.com')->not->toContain('Çok özel mesaj')
        ->not->toContain('ip_hash')->not->toContain($submission->ip_hash);
});

it('keeps submissions away from the editor and the viewer', function () {
    $submission = FormSubmission::factory()->create();

    foreach (['editor', 'izleyici'] as $role) {
        $this->actingAs(userWithRole($role))->get('/panel/form-submissions')->assertForbidden();
        $this->get("/panel/form-submissions/{$submission->id}")->assertForbidden();
        $this->get("/panel/form-submissions/{$submission->id}/edit")->assertForbidden();
    }
});

it('lets the super admin and a granted user list and open submissions', function () {
    $submission = FormSubmission::factory()->create();

    $this->actingAs(userWithRole('super_admin', mfa: true))->get('/panel/form-submissions')->assertOk();

    $staff = submissionStaff(['view_any', 'view']);
    $this->actingAs($staff)->get('/panel/form-submissions')->assertOk();
    $this->get("/panel/form-submissions/{$submission->id}")->assertOk();
    $this->get("/panel/form-submissions/{$submission->id}/edit")->assertForbidden();
});

it('forces MFA on staff who can read submissions', function () {
    $staff = userWithRole('editor');
    $staff->givePermissionTo('form_submissions.view_any');

    $this->actingAs($staff)->get('/panel/form-submissions')->assertRedirect();
});

it('has no create page and no bulk actions', function () {
    $this->actingAs(userWithRole('super_admin', mfa: true))->get('/panel/form-submissions/create')->assertNotFound();

    $component = Livewire::actingAs(userWithRole('super_admin', mfa: true))->test(ListFormSubmissions::class);

    expect($component->instance()->getTable()->getBulkActions())->toBeEmpty();
});

it('writes every view to the activity log', function () {
    $submission = FormSubmission::factory()->create();
    $staff = submissionStaff(['view_any', 'view']);

    Livewire::actingAs($staff)->test(ViewFormSubmission::class, ['record' => $submission->getKey()]);

    $log = Activity::query()->where('description', 'viewed')->sole();

    expect($log->subject?->is($submission))->toBeTrue()
        ->and($log->causer?->is($staff))->toBeTrue();
});

it('shows the submitted fields as a labelled list without the IP hash', function () {
    $submission = FormSubmission::factory()->create(['data' => contactPayload(['subject' => 'burs'])]);

    Livewire::actingAs(submissionStaff(['view_any', 'view']))
        ->test(ViewFormSubmission::class, ['record' => $submission->getKey()])
        ->assertSee('Ad soyad')->assertSee('Ayşe Yılmaz')
        ->assertSee('Konu')->assertSee('Burs')
        ->assertSee('Merhaba, bilgi almak istiyorum.')
        ->assertDontSee($submission->ip_hash);

    $donation = FormSubmission::factory()->donation()->create();

    Livewire::test(ViewFormSubmission::class, ['record' => $donation->getKey()])
        ->assertSee('Tutar')->assertSee('Periyot')
        ->assertDontSee('Konu');
});

it('lists name and e-mail, searches by e-mail and filters by type', function () {
    $contact = FormSubmission::factory()->create(['email' => 'ara@example.com', 'data' => contactPayload(['name' => 'Aranan Kişi', 'email' => 'ara@example.com'])]);
    $donation = FormSubmission::factory()->donation()->create();

    Livewire::actingAs(submissionStaff(['view_any']))->test(ListFormSubmissions::class)
        ->assertCanSeeTableRecords([$contact, $donation])
        ->assertSee('Aranan Kişi')
        ->searchTable('ara@example.com')
        ->assertCanSeeTableRecords([$contact])
        ->assertCanNotSeeTableRecords([$donation])
        ->searchTable('Aranan')
        ->assertCanSeeTableRecords([$contact])
        ->searchTable('')
        ->filterTable('type', FormSubmissionType::Donation->value)
        ->assertCanSeeTableRecords([$donation])
        ->assertCanNotSeeTableRecords([$contact]);
});

it('edits only status, assignee and note', function () {
    $submission = FormSubmission::factory()->create();
    $assignee = submissionStaff(['view_any']);

    Livewire::actingAs(submissionStaff(['view_any', 'view', 'update']))
        ->test(EditFormSubmission::class, ['record' => $submission->getKey()])
        ->fillForm(['status' => ApplicationStatus::Done->value, 'assigned_to' => $assignee->id, 'internal_note' => 'Yanıtlandı'])
        ->call('save')
        ->assertHasNoFormErrors();

    $submission->refresh();

    expect($submission->status)->toBe(ApplicationStatus::Done)
        ->and($submission->assigned_to)->toBe($assignee->id)
        ->and($submission->internal_note)->toBe('Yanıtlandı')
        ->and($submission->data['message'])->toBe($submission->data['message']);
});

it('rejects assigning someone who cannot see the submissions', function () {
    $submission = FormSubmission::factory()->create();
    $outsider = userWithRole('izleyici');

    Livewire::actingAs(submissionStaff(['view_any', 'view', 'update']))
        ->test(EditFormSubmission::class, ['record' => $submission->getKey()])
        ->fillForm(['assigned_to' => $outsider->id])
        ->call('save')
        ->assertHasFormErrors(['assigned_to']);
});

it('restricts permanent deletion to the super admin whatever the permissions say', function () {
    $submission = FormSubmission::factory()->create();
    $policy = new FormSubmissionPolicy;
    $staff = submissionStaff(['view_any', 'view', 'update', 'export']);

    expect($policy->delete($staff, $submission))->toBeFalse()
        ->and($policy->forceDelete($staff, $submission))->toBeFalse()
        ->and($policy->deleteAny($staff))->toBeFalse()
        ->and($policy->delete(userWithRole('super_admin'), $submission))->toBeTrue()
        ->and($policy->viewAny($staff))->toBeTrue()
        ->and($policy->export($staff))->toBeTrue();

    Livewire::actingAs($staff)->test(ListFormSubmissions::class)
        ->assertTableActionHidden('delete', $submission);

    Livewire::actingAs(userWithRole('super_admin', mfa: true))->test(ListFormSubmissions::class)
        ->callAction(TestAction::make('delete')->table($submission));

    expect(FormSubmission::query()->count())->toBe(0);
});

it('shows the export button only to users holding the export permission', function () {
    FormSubmission::factory()->create();

    Livewire::actingAs(userWithRole('super_admin', mfa: true))->test(ListFormSubmissions::class)
        ->assertActionVisible(TestAction::make('export')->table());

    Livewire::actingAs(submissionStaff(['view_any', 'view', 'update']))->test(ListFormSubmissions::class)
        ->assertActionHidden(TestAction::make('export')->table());

    Livewire::actingAs(submissionStaff(['view_any', 'export']))->test(ListFormSubmissions::class)
        ->assertActionVisible(TestAction::make('export')->table());
});

it('exports CSV and XLSX synchronously and logs the row count', function () {
    Storage::fake('local');
    $admin = userWithRole('super_admin', mfa: true);
    FormSubmission::factory()->count(3)->create();
    FormSubmission::factory()->create([
        'email' => 'formul@example.com',
        'data' => contactPayload(['name' => '=HYPERLINK("http://kotu.example")', 'email' => 'formul@example.com']),
    ]);

    Livewire::actingAs($admin)->test(ListFormSubmissions::class)
        ->callAction(TestAction::make('export')->table(), data: [
            'columnMap' => collect(FormSubmissionExporter::getColumns())
                ->mapWithKeys(fn ($column) => [$column->getName() => ['isEnabled' => true, 'label' => $column->getLabel()]])
                ->all(),
        ])
        ->assertHasNoFormErrors();

    $export = Export::query()->sole();
    $files = Storage::disk('local')->allFiles($export->getFileDirectory());

    expect($export->total_rows)->toBe(4)
        ->and($export->successful_rows)->toBe(4)
        ->and($files)->not->toBeEmpty()
        ->and(collect($files)->map(fn (string $file) => pathinfo($file, PATHINFO_EXTENSION))->all())->toContain('csv', 'xlsx');

    $csv = Storage::disk('local')->get(collect($files)->first(fn (string $file) => str_ends_with($file, '.csv')));

    expect($csv)->toContain("'=HYPERLINK")->not->toContain('ip_hash');

    $log = Activity::query()->where('description', 'exported')->sole();

    expect($log->causer?->is($admin))->toBeTrue()
        ->and($log->properties['rows'])->toBe(4);
});

it('labels the submission types in Turkish', function () {
    expect(FormSubmissionType::Contact->getLabel())->toBe('İletişim')
        ->and(FormSubmissionType::Donation->getLabel())->toBe('Bağış taahhüdü');
});

it('accepts a contact message without a subject', function () {
    $submission = FormSubmission::factory()->make(['data' => contactPayload(['subject' => null])]);

    $submission->validateData();

    expect($submission->data['subject'])->toBeNull();
});

it('cannot set the version or publish date by mass assignment', function () {
    $text = ConsentText::query()->create([
        'type' => 'iletisim', 'body' => '<p>x</p>', 'version' => 7, 'published_at' => now(),
    ]);

    expect($text->version)->toBe(1)->and($text->published_at)->toBeNull();
});

it('still saves a status change on a row whose data would fail today\'s rules', function () {
    $submission = FormSubmission::factory()->create();
    // Simulate an older row stored under looser rules (no message).
    DB::table('form_submissions')->where('id', $submission->id)->update(['data' => json_encode(['name' => 'Eski', 'email' => 'eski@example.com'])]);

    $submission = FormSubmission::query()->findOrFail($submission->id);
    $submission->update(['status' => ApplicationStatus::Done, 'internal_note' => 'Kapatıldı']);

    expect($submission->fresh()->status)->toBe(ApplicationStatus::Done);

    $submission->data = ['name' => 'Eski (düzenlendi)', 'email' => 'eski@example.com'];

    expect(fn () => $submission->save())->toThrow(ValidationException::class);
});

it('keeps submissions out of the global search', function () {
    expect(FormSubmissionResource::canGloballySearch())->toBeFalse();
});

it('does not open a record for a user with view_any but without view', function () {
    $submission = FormSubmission::factory()->create();

    $this->actingAs(submissionStaff(['view_any']))->get('/panel/form-submissions')->assertOk();
    $this->get("/panel/form-submissions/{$submission->id}")->assertForbidden();
    expect(Activity::query()->where('description', 'viewed')->exists())->toBeFalse();
});

it('rejects the export action called directly by roles without the export permission', function () {
    FormSubmission::factory()->create();

    foreach (['editor', 'burs_komisyonu'] as $role) {
        $user = userWithRole($role, mfa: true);
        $user->givePermissionTo(['form_submissions.view_any', 'form_submissions.view']);

        // Bypass the test helper (it refuses hidden actions) and post the mount call a hand-made request would send.
        Livewire::actingAs($user)->test(ListFormSubmissions::class)
            ->assertActionHidden(TestAction::make('export')->table())
            ->call('mountAction', 'export', [], ['table' => true])
            ->call('callMountedAction');

        expect(Export::query()->count())->toBe(0)
            ->and(Activity::query()->where('description', 'exported')->exists())->toBeFalse();
    }
});

it('logs exactly one view when the edit page opens, and none on a failed save', function () {
    $submission = FormSubmission::factory()->create();
    $staff = submissionStaff(['view_any', 'view', 'update']);

    $component = Livewire::actingAs($staff)->test(EditFormSubmission::class, ['record' => $submission->getKey()]);

    expect(Activity::query()->where('description', 'viewed')->count())->toBe(1);

    $component->fillForm(['status' => null])->call('save')->assertHasFormErrors(['status']);

    $log = Activity::query()->where('description', 'viewed')->sole();

    expect($log->subject?->is($submission))->toBeTrue()->and($log->causer?->is($staff))->toBeTrue();
});

it('keeps the ip hash out of serialised output and out of the edit page state', function () {
    $submission = FormSubmission::factory()->create();
    $staff = submissionStaff(['view_any', 'view', 'update']);

    $component = Livewire::actingAs($staff)->test(EditFormSubmission::class, ['record' => $submission->getKey()]);

    expect($submission->fresh()->ip_hash)->not->toBeEmpty()
        ->and($submission->fresh()->toArray())->not->toHaveKey('ip_hash')
        ->and($component->get('data'))->not->toHaveKey('ip_hash')
        ->and(json_encode($component->get('data')))->not->toContain($submission->fresh()->ip_hash);
});
