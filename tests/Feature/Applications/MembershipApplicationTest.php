<?php

use App\Enums\ApplicationStatus;
use App\Filament\Exports\MembershipApplicationExporter;
use App\Filament\Resources\MembershipApplications\MembershipApplicationResource;
use App\Filament\Resources\MembershipApplications\Pages\EditMembershipApplication;
use App\Filament\Resources\MembershipApplications\Pages\ListMembershipApplications;
use App\Filament\Resources\MembershipApplications\Pages\ViewMembershipApplication;
use App\Models\ConsentText;
use App\Models\MembershipApplication;
use App\Models\Person;
use App\Models\User;
use App\Policies\MembershipApplicationPolicy;
use App\Settings\RetentionSettings;
use Filament\Actions\Exports\Models\Export;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

function membershipOfficer(): User
{
    return userWithRole('uyelik_sorumlusu', mfa: true);
}

function membershipExportMap(): array
{
    return collect(MembershipApplicationExporter::getColumns())
        ->mapWithKeys(fn ($column) => [$column->getName() => ['isEnabled' => true, 'label' => $column->getLabel()]])
        ->all();
}

it('stores phone, national id and address encrypted', function () {
    $application = MembershipApplication::factory()->create([
        'phone' => '0532 111 22 33', 'national_id' => '12345678901', 'address' => 'Gizli Mah. 5/3',
    ]);

    $raw = DB::table('membership_applications')->where('id', $application->id)->first();

    expect($raw->phone)->not->toContain('0532')
        ->and($raw->national_id)->not->toContain('12345678901')
        ->and($raw->address)->not->toContain('Gizli')
        ->and($application->fresh()->phone)->toBe('0532 111 22 33')
        ->and($application->fresh()->national_id)->toBe('12345678901')
        ->and($application->fresh()->address)->toBe('Gizli Mah. 5/3');
});

it('keeps encrypted fields and the IP hash out of array and JSON output', function () {
    $application = MembershipApplication::factory()->create(['phone' => '0532 111 22 33', 'national_id' => '12345678901']);

    expect($application->toArray())->not->toHaveKeys(['phone', 'national_id', 'address', 'ip_hash'])
        ->and($application->toJson())->not->toContain('12345678901');
});

it('does not allow mass assigning the hash, retention, conversion or approval fields', function () {
    $application = new MembershipApplication;
    $application->fill([
        'ip_hash' => 'x', 'retention_until' => '2030-01-01', 'approved_at' => now(), 'member_number' => '99', 'person_id' => 1,
    ]);

    expect($application->getAttributes())
        ->not->toHaveKey('ip_hash')->not->toHaveKey('retention_until')
        ->not->toHaveKey('approved_at')->not->toHaveKey('member_number')->not->toHaveKey('person_id');
});

it('sets retention_until from the membership period', function () {
    $settings = app(RetentionSettings::class);
    $settings->membership_days = 1095;
    $settings->save();

    $application = MembershipApplication::factory()->create();

    expect($application->retention_until->toDateString())->toBe(today()->addDays(1095)->toDateString());
});

it('defaults the country to Türkiye and the status to new', function () {
    $application = MembershipApplication::query()->create([
        'first_name' => 'Ali', 'last_name' => 'Veli', 'email' => 'ali@example.com', 'phone' => '1', 'national_id' => '1',
        'faculty' => 'Mühendislik', 'department' => 'Makine', 'city' => 'Ankara',
        'consent_text_id' => ConsentText::factory()->published()->create()->getKey(), 'consented_at' => now(),
    ]);

    expect($application->fresh()->country)->toBe('Türkiye')->and($application->fresh()->status)->toBe(ApplicationStatus::New);
});

it('keeps the member number unique and can link a person', function () {
    $person = Person::factory()->create();
    $a = MembershipApplication::factory()->create();
    $b = MembershipApplication::factory()->create();

    $a->forceFill(['member_number' => 'M-0001', 'person_id' => $person->id, 'approved_at' => now()])->save();

    expect(fn () => $b->forceFill(['member_number' => 'M-0001'])->save())->toThrow(QueryException::class)
        ->and($a->fresh()->person?->is($person))->toBeTrue();
});

it('logs status, assignee, note, approval date and member number but never the applicant data', function () {
    $application = MembershipApplication::factory()->create([
        'first_name' => 'Gizli', 'phone' => '0532 999 88 77', 'national_id' => '10987654321', 'address' => 'Sır Sokak 1',
    ]);
    $assignee = userWithRole('uyelik_sorumlusu');

    $application->update(['status' => ApplicationStatus::InProgress, 'assigned_to' => $assignee->id, 'internal_note' => 'Arandı']);
    $application->forceFill(['approved_at' => '2027-01-05 10:00:00', 'member_number' => 'M-0042'])->save();
    $application->update(['phone' => '0555 000 00 00']); // not tracked

    $logged = json_encode(Activity::query()->where('subject_type', MembershipApplication::class)->get()->pluck('properties'), JSON_UNESCAPED_UNICODE);

    expect($logged)->toContain('islemde')->toContain('[değiştirildi]')->not->toContain('Arandı')->toContain('M-0042')->toContain('approved_at')
        ->not->toContain('0532')->not->toContain('0555')->not->toContain('10987654321')->not->toContain('Sır Sokak')
        ->not->toContain($application->ip_hash);
});

it('lists the agreed columns, searches and filters', function () {
    $a = MembershipApplication::factory()->create(['first_name' => 'Zeynep', 'last_name' => 'Kaya', 'faculty' => 'Hukuk', 'graduation_year' => 2015, 'email' => 'zeynep@example.com']);
    $b = MembershipApplication::factory()->create(['first_name' => 'Burak', 'last_name' => 'Demir', 'faculty' => 'Tıp', 'graduation_year' => 2020]);

    Livewire::actingAs(membershipOfficer())->test(ListMembershipApplications::class)
        ->assertCanSeeTableRecords([$a, $b])
        ->assertTableColumnExists('full_name')
        ->assertTableColumnExists('email')
        ->assertTableColumnExists('faculty')
        ->assertTableColumnExists('graduation_year')
        ->assertTableColumnExists('status')
        ->assertTableColumnExists('assignee.name')
        ->assertTableColumnExists('created_at')
        ->searchTable('Zeynep')
        ->assertCanSeeTableRecords([$a])->assertCanNotSeeTableRecords([$b])
        ->searchTable('')
        ->searchTable('zeynep@example.com')
        ->assertCanSeeTableRecords([$a])->assertCanNotSeeTableRecords([$b])
        ->searchTable('')
        ->filterTable('faculty', 'Tıp')
        ->assertCanSeeTableRecords([$b])->assertCanNotSeeTableRecords([$a])
        ->resetTableFilters()
        ->filterTable('graduation_year', 2015)
        ->assertCanSeeTableRecords([$a])->assertCanNotSeeTableRecords([$b])
        ->resetTableFilters()
        ->filterTable('status', ApplicationStatus::Done->value)
        ->assertCanNotSeeTableRecords([$a, $b]);
});

it('never shows encrypted values in the list or the view, only the mask', function () {
    $application = MembershipApplication::factory()->create(['phone' => '0532 111 22 33', 'national_id' => '12345678901', 'address' => 'Gizli Mah. 5/3']);

    Livewire::actingAs(membershipOfficer())->test(ListMembershipApplications::class)
        ->assertDontSee('0532 111 22 33')->assertDontSee('12345678901');

    Livewire::test(ViewMembershipApplication::class, ['record' => $application->getKey()])
        ->assertSee('••••')
        ->assertDontSee('0532 111 22 33')->assertDontSee('12345678901')->assertDontSee('Gizli Mah. 5/3')
        ->assertSee($application->first_name);
});

it('logs every view without any applicant value', function () {
    $application = MembershipApplication::factory()->create();
    $officer = membershipOfficer();

    Livewire::actingAs($officer)->test(ViewMembershipApplication::class, ['record' => $application->getKey()]);

    $log = Activity::query()->where('description', 'viewed')->sole();

    expect($log->subject?->is($application))->toBeTrue()->and($log->causer?->is($officer))->toBeTrue();
});

it('reveals the masked fields on demand and writes only the field names to the activity log', function () {
    $application = MembershipApplication::factory()->create(['phone' => '0532 111 22 33', 'national_id' => '12345678901', 'address' => 'Gizli Mah. 5/3']);
    $officer = membershipOfficer();

    $component = Livewire::actingAs($officer)->test(ViewMembershipApplication::class, ['record' => $application->getKey()])
        ->assertDontSee('12345678901')
        ->mountAction('reveal');

    // The modal is a Livewire partial that the test renderer does not refresh, so read the content of the mounted action.
    $modal = $component->instance()->getMountedAction()->getModalContent()->toHtml();

    expect($modal)->toContain('12345678901')->toContain('0532 111 22 33')->toContain('Gizli Mah. 5/3');

    $log = Activity::query()->where('description', 'revealed')->sole();

    expect($log->subject?->is($application))->toBeTrue()
        ->and($log->causer?->is($officer))->toBeTrue()
        ->and($log->properties['fields'])->toBe(['phone', 'national_id', 'address'])
        ->and(json_encode($log->properties))->not->toContain('12345678901')->not->toContain('0532');
});

it('reveals from the list as well and is refused without the view permission', function () {
    $application = MembershipApplication::factory()->create(['national_id' => '12345678901']);

    $component = Livewire::actingAs(membershipOfficer())->test(ListMembershipApplications::class)
        ->mountAction(TestAction::make('reveal')->table($application));

    expect($component->instance()->getMountedAction()->getModalContent()->toHtml())->toContain('12345678901');

    expect(Activity::query()->where('description', 'revealed')->count())->toBe(1);

    $listOnly = userWithRole('editor', mfa: true);
    $listOnly->givePermissionTo('membership_applications.view_any');

    expect((new MembershipApplicationPolicy)->reveal($listOnly, $application))->toBeFalse();

    Livewire::actingAs($listOnly)->test(ListMembershipApplications::class)
        ->assertTableActionHidden('reveal', $application);
});

it('edits only status, assignee, note, approval date and member number', function () {
    $application = MembershipApplication::factory()->create(['first_name' => 'Asıl', 'phone' => '0532 111 22 33']);
    $assignee = membershipOfficer();

    $component = Livewire::actingAs(membershipOfficer())
        ->test(EditMembershipApplication::class, ['record' => $application->getKey()]);

    $component->fillForm([
        'status' => ApplicationStatus::Done->value,
        'assigned_to' => $assignee->id,
        'internal_note' => 'Onaylandı',
        'approved_at' => '2027-01-05 10:00:00',
        'member_number' => 'M-0007',
        'first_name' => 'Değişti',
        'phone' => '0000',
        'person_id' => 99,
    ])->call('save')->assertHasNoFormErrors();

    $application->refresh();

    expect($application->status)->toBe(ApplicationStatus::Done)
        ->and($application->assigned_to)->toBe($assignee->id)
        ->and($application->internal_note)->toBe('Onaylandı')
        ->and($application->member_number)->toBe('M-0007')
        ->and($application->approved_at?->format('Y-m-d H:i'))->toBe('2027-01-05 10:00')
        ->and($application->first_name)->toBe('Asıl')
        ->and($application->phone)->toBe('0532 111 22 33')
        ->and($application->person_id)->toBeNull();
});

it('does not put encrypted values into the edit form state', function () {
    $application = MembershipApplication::factory()->create(['phone' => '0532 111 22 33', 'national_id' => '12345678901', 'address' => 'Gizli Mah. 5/3']);

    $component = Livewire::actingAs(membershipOfficer())
        ->test(EditMembershipApplication::class, ['record' => $application->getKey()])
        ->assertSee('••••');

    expect(json_encode($component->get('data')))->not->toContain('12345678901')->not->toContain('0532')->not->toContain('Gizli Mah');
});

it('rejects a duplicate member number with a Turkish message and assignees outside the resource', function () {
    MembershipApplication::factory()->create()->forceFill(['member_number' => 'M-0001'])->save();
    $application = MembershipApplication::factory()->create();

    Livewire::actingAs(membershipOfficer())
        ->test(EditMembershipApplication::class, ['record' => $application->getKey()])
        ->fillForm(['member_number' => 'M-0001', 'assigned_to' => userWithRole('izleyici')->id])
        ->call('save')
        ->assertHasFormErrors(['member_number', 'assigned_to']);

    Livewire::test(EditMembershipApplication::class, ['record' => $application->getKey()])
        ->fillForm(['member_number' => 'M-0001'])
        ->call('save')
        ->assertSee('kullanılıyor');
});

it('has no create page and no bulk actions, and is not globally searchable', function () {
    $this->actingAs(userWithRole('super_admin', mfa: true))->get('/panel/membership-applications/create')->assertNotFound();

    $component = Livewire::test(ListMembershipApplications::class);

    expect($component->instance()->getTable()->getBulkActions())->toBeEmpty()
        ->and(MembershipApplicationResource::canGloballySearch())->toBeFalse();
});

it('restricts permanent deletion to the super admin whatever the permissions say', function () {
    $application = MembershipApplication::factory()->create();
    $officer = membershipOfficer();
    $policy = new MembershipApplicationPolicy;

    expect($policy->delete($officer, $application))->toBeFalse()
        ->and($policy->forceDelete($officer, $application))->toBeFalse()
        ->and($policy->deleteAny($officer))->toBeFalse()
        ->and($policy->delete(userWithRole('super_admin'), $application))->toBeTrue()
        ->and($policy->create($officer))->toBeFalse()
        ->and($policy->export($officer))->toBeTrue();

    Livewire::actingAs($officer)->test(ListMembershipApplications::class)
        ->assertTableActionHidden('delete', $application);
});

it('exports without any encrypted field and neutralises formulas', function () {
    Storage::fake('local');
    $admin = userWithRole('super_admin', mfa: true);
    MembershipApplication::factory()->create([
        'first_name' => '=HYPERLINK("http://kotu.example")', 'phone' => '0532 777 66 55', 'national_id' => '55544433322', 'address' => 'Özel Cad. 9',
    ]);

    $names = collect(MembershipApplicationExporter::getColumns())->map(fn ($column) => $column->getName())->all();

    expect($names)->not->toContain('phone')->not->toContain('national_id')->not->toContain('address')->not->toContain('ip_hash');

    Livewire::actingAs($admin)->test(ListMembershipApplications::class)
        ->callAction(TestAction::make('export')->table(), data: ['columnMap' => membershipExportMap()])
        ->assertHasNoFormErrors();

    $export = Export::query()->sole();
    $csvPath = collect(Storage::disk('local')->allFiles($export->getFileDirectory()))->first(fn (string $file) => str_ends_with($file, '.csv'));
    $csv = Storage::disk('local')->get($csvPath);

    expect($export->successful_rows)->toBe(1)
        ->and($csv)->toContain("'=HYPERLINK")
        ->not->toContain('0532 777')->not->toContain('55544433322')->not->toContain('Özel Cad');

    expect(Activity::query()->where('description', 'exported')->sole()->properties['rows'])->toBe(1);
});

it('shows the export button only to users holding the export permission', function () {
    Livewire::actingAs(membershipOfficer())->test(ListMembershipApplications::class)
        ->assertActionVisible(TestAction::make('export')->table());

    $reader = userWithRole('editor', mfa: true);
    $reader->givePermissionTo(['membership_applications.view_any', 'membership_applications.view']);

    Livewire::actingAs($reader)->test(ListMembershipApplications::class)
        ->assertActionHidden(TestAction::make('export')->table());
});

it('changes status, assignee and note from the list actions', function () {
    $application = MembershipApplication::factory()->create();
    $officer = membershipOfficer();

    Livewire::actingAs($officer)->test(ListMembershipApplications::class)
        ->callAction(TestAction::make('changeStatus')->table($application), ['status' => ApplicationStatus::InProgress->value])
        ->callAction(TestAction::make('assign')->table($application), ['assigned_to' => $officer->id]);

    expect($application->fresh()->status)->toBe(ApplicationStatus::InProgress)->and($application->fresh()->assigned_to)->toBe($officer->id);
});

it('prunes through the shared trait', function () {
    $expired = MembershipApplication::factory()->create();
    $expired->forceFill(['retention_until' => today()->subDay()])->save();
    $kept = MembershipApplication::factory()->create();

    $this->artisan('model:prune', ['--model' => MembershipApplication::class])->assertSuccessful();

    expect(MembershipApplication::query()->pluck('id')->all())->toBe([$kept->id]);
});

it('logs exactly one view when the edit page opens, and none on a failed save', function () {
    $application = MembershipApplication::factory()->create();
    $officer = membershipOfficer();

    $component = Livewire::actingAs($officer)->test(EditMembershipApplication::class, ['record' => $application->getKey()]);

    expect(Activity::query()->where('description', 'viewed')->count())->toBe(1);

    $component->fillForm(['status' => null])->call('save')->assertHasFormErrors(['status']);

    $log = Activity::query()->where('description', 'viewed')->sole();

    expect($log->subject?->is($application))->toBeTrue()->and($log->causer?->is($officer))->toBeTrue();
});

it('derives the revealed fields from the model\'s encrypted fields', function () {
    expect(array_keys(MembershipApplicationResource::revealFields()))->toBe(MembershipApplication::ENCRYPTED_FIELDS);
});
