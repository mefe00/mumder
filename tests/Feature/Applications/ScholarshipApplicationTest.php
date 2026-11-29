<?php

use App\Enums\ApplicationStatus;
use App\Filament\Exports\ScholarshipApplicationExporter;
use App\Filament\Resources\ScholarshipApplications\Pages\EditScholarshipApplication;
use App\Filament\Resources\ScholarshipApplications\Pages\ListScholarshipApplications;
use App\Filament\Resources\ScholarshipApplications\Pages\ViewScholarshipApplication;
use App\Filament\Resources\ScholarshipApplications\ScholarshipApplicationResource;
use App\Http\Controllers\PrivateMediaController;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipPeriod;
use App\Models\User;
use App\Policies\ScholarshipApplicationPolicy;
use App\Settings\RetentionSettings;
use Filament\Actions\Exports\Models\Export;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileIsTooBig;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileUnacceptableForCollection;
use Spatie\MediaLibrary\MediaCollections\File;

function scholarshipCommittee(): User
{
    return userWithRole('burs_komisyonu', mfa: true);
}

function scholarshipSensitive(): array
{
    return [
        'phone' => '0532 444 33 22', 'national_id' => '11122233344', 'birth_date' => '2003-04-05',
        'address' => 'Gizli Mah. 7/2', 'family_monthly_income' => '18500', 'household_size' => '5',
        'family_details' => 'Babam emekli, annem çalışmıyor', 'other_scholarship_details' => 'KYK bursu',
    ];
}

it('stores the family finance data and other sensitive fields encrypted', function () {
    $application = ScholarshipApplication::factory()->create(scholarshipSensitive());

    $raw = (array) DB::table('scholarship_applications')->where('id', $application->id)->first();

    foreach (['phone' => '0532', 'national_id' => '11122233344', 'birth_date' => '2003', 'address' => 'Gizli',
        'family_monthly_income' => '18500', 'household_size' => '5', 'family_details' => 'emekli', 'other_scholarship_details' => 'KYK'] as $column => $needle) {
        expect($raw[$column])->not->toContain($needle, "{$column} stored in plain text");
    }

    $fresh = $application->fresh();

    expect($fresh->family_monthly_income)->toBe('18500')
        ->and($fresh->household_size)->toBe('5')
        ->and($fresh->birth_date)->toBe('2003-04-05')
        ->and($fresh->family_details)->toBe('Babam emekli, annem çalışmıyor');
});

it('keeps encrypted fields out of array output', function () {
    $application = ScholarshipApplication::factory()->create(scholarshipSensitive());

    expect($application->toArray())->not->toHaveKeys(array_keys(scholarshipSensitive()))
        ->and($application->toJson())->not->toContain('18500');
});

it('writes no plain value to the activity log on update', function () {
    $application = ScholarshipApplication::factory()->create(scholarshipSensitive());
    $assignee = userWithRole('burs_komisyonu');

    $application->update(['status' => ApplicationStatus::InProgress, 'assigned_to' => $assignee->id, 'internal_note' => 'Belgeler tamam']);
    $application->update(['family_monthly_income' => '99999', 'family_details' => 'Yeni detay', 'statement' => 'Yeni metin']);

    $logged = json_encode(Activity::query()->where('subject_type', ScholarshipApplication::class)->get()->pluck('properties'), JSON_UNESCAPED_UNICODE);

    expect($logged)->toContain('islemde')->toContain('[değiştirildi]')->not->toContain('Belgeler tamam')
        ->not->toContain('18500')->not->toContain('99999')->not->toContain('Yeni detay')
        ->not->toContain('emekli')->not->toContain('11122233344')->not->toContain('Yeni metin')
        ->not->toContain('family_monthly_income');
});

it('does not allow mass assigning the hash or the retention date', function () {
    $application = new ScholarshipApplication;
    $application->fill(['ip_hash' => 'x', 'retention_until' => '2030-01-01']);

    expect($application->getAttributes())->not->toHaveKey('ip_hash')->not->toHaveKey('retention_until');
});

it('sets retention_until from the scholarship period and keeps its period', function () {
    $settings = app(RetentionSettings::class);
    $settings->scholarship_days = 730;
    $settings->save();

    $application = ScholarshipApplication::factory()->create();

    expect($application->retention_until->toDateString())->toBe(today()->addDays(730)->toDateString())
        ->and($application->period)->toBeInstanceOf(ScholarshipPeriod::class);
});

it('refuses to delete a period row that still has applications at the database level', function () {
    $application = ScholarshipApplication::factory()->create();

    expect(fn () => DB::table('scholarship_periods')->where('id', $application->scholarship_period_id)->delete())
        ->toThrow(QueryException::class);
});

it('accepts only pdf, jpeg and png documents', function () {
    Storage::fake('local');
    $application = ScholarshipApplication::factory()->create();

    $application->addMediaFromString(scholarshipPdf())->usingFileName('transkript.pdf')->toMediaCollection('documents');

    expect(fn () => $application->addMediaFromString('düz metin')->usingFileName('not.txt')->toMediaCollection('documents'))
        ->toThrow(FileUnacceptableForCollection::class);

    $media = $application->getFirstMedia('documents');

    expect($media->disk)->toBe('local')->and($application->getMedia('documents'))->toHaveCount(1);
    Storage::disk('local')->assertExists($media->getPathRelativeToRoot());
});

function scholarshipPdf(): string
{
    return "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n";
}

it('lists the agreed columns, searches and filters', function () {
    $period = ScholarshipPeriod::factory()->create();
    $a = ScholarshipApplication::factory()->for($period, 'period')->create(['first_name' => 'Elif', 'last_name' => 'Aydın', 'faculty' => 'Hukuk', 'class_year' => 2]);
    $b = ScholarshipApplication::factory()->create(['faculty' => 'Tıp', 'class_year' => 4]);

    Livewire::actingAs(scholarshipCommittee())->test(ListScholarshipApplications::class)
        ->assertCanSeeTableRecords([$a, $b])
        ->assertTableColumnExists('full_name')
        ->assertTableColumnExists('faculty')
        ->assertTableColumnExists('class_year')
        ->assertTableColumnExists('gpa')
        ->assertTableColumnExists('period.title')
        ->assertTableColumnExists('status')
        ->assertTableColumnExists('assignee.name')
        ->assertTableColumnExists('created_at')
        ->searchTable('Elif')
        ->assertCanSeeTableRecords([$a])->assertCanNotSeeTableRecords([$b])
        ->searchTable('')
        ->filterTable('scholarship_period_id', $period->id)
        ->assertCanSeeTableRecords([$a])->assertCanNotSeeTableRecords([$b])
        ->resetTableFilters()
        ->filterTable('faculty', 'Tıp')
        ->assertCanSeeTableRecords([$b])->assertCanNotSeeTableRecords([$a])
        ->resetTableFilters()
        ->filterTable('class_year', 2)
        ->assertCanSeeTableRecords([$a])->assertCanNotSeeTableRecords([$b]);
});

it('shows the masked view with documents and no sensitive value', function () {
    Storage::fake('local');
    $application = ScholarshipApplication::factory()->create(scholarshipSensitive() + ['statement' => 'Okumak istiyorum <b>çok</b>']);
    $application->addMediaFromString(scholarshipPdf())->usingFileName('transkript.pdf')->toMediaCollection('documents');

    Livewire::actingAs(scholarshipCommittee())->test(ViewScholarshipApplication::class, ['record' => $application->getKey()])
        ->assertSee('••••')
        ->assertSee('transkript.pdf')
        ->assertSee('Okumak istiyorum')
        ->assertDontSee('18500')->assertDontSee('11122233344')->assertDontSee('Babam emekli')->assertDontSee('KYK bursu');
});

it('reveals sensitive fields on demand and logs only the field names', function () {
    $application = ScholarshipApplication::factory()->create(scholarshipSensitive());
    $committee = scholarshipCommittee();

    $component = Livewire::actingAs($committee)->test(ViewScholarshipApplication::class, ['record' => $application->getKey()])
        ->mountAction('reveal');

    // The modal is a Livewire partial that the test renderer does not refresh, so read the content of the mounted action.
    expect($component->instance()->getMountedAction()->getModalContent()->toHtml())
        ->toContain('18500')->toContain('Babam emekli, annem çalışmıyor')->toContain('KYK bursu');

    $log = Activity::query()->where('description', 'revealed')->sole();

    expect($log->causer?->is($committee))->toBeTrue()
        ->and($log->properties['fields'])->toContain('family_monthly_income', 'national_id', 'family_details')
        ->and(json_encode($log->properties))->not->toContain('18500')->not->toContain('emekli');
});

it('generates a five minute signed download link for a document and serves it', function () {
    Storage::fake('local');
    $application = ScholarshipApplication::factory()->create();
    $media = $application->addMediaFromString(scholarshipPdf())->usingFileName('transkript.pdf')->toMediaCollection('documents');
    $committee = scholarshipCommittee();

    $component = Livewire::actingAs($committee)->test(ViewScholarshipApplication::class, ['record' => $application->getKey()])
        ->callAction(TestAction::make("download_{$media->id}")->schemaComponent('documents'))
        ->assertRedirect();

    $url = PrivateMediaController::urlFor($media);

    expect($url)->toContain('signature=')->toContain('expires=');

    $this->actingAs($committee)->get($url)->assertOk()->assertDownload('transkript.pdf');
    expect(Activity::query()->where('description', 'downloaded')->count())->toBe(1);
});

it('edits only status, assignee and note', function () {
    $application = ScholarshipApplication::factory()->create(['first_name' => 'Asıl', 'family_monthly_income' => '18500']);
    $committee = scholarshipCommittee();

    Livewire::actingAs($committee)->test(EditScholarshipApplication::class, ['record' => $application->getKey()])
        ->fillForm([
            'status' => ApplicationStatus::Done->value, 'assigned_to' => $committee->id, 'internal_note' => 'Kabul',
            'first_name' => 'Değişti', 'family_monthly_income' => '1', 'gpa' => '1.00', 'scholarship_period_id' => 999,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $application->refresh();

    expect($application->status)->toBe(ApplicationStatus::Done)
        ->and($application->internal_note)->toBe('Kabul')
        ->and($application->first_name)->toBe('Asıl')
        ->and($application->family_monthly_income)->toBe('18500')
        ->and($application->gpa)->not->toBe('1.00');
});

it('does not put encrypted values into the edit form state', function () {
    $application = ScholarshipApplication::factory()->create(scholarshipSensitive());

    $component = Livewire::actingAs(scholarshipCommittee())
        ->test(EditScholarshipApplication::class, ['record' => $application->getKey()])
        ->assertSee('••••');

    expect(json_encode($component->get('data')))->not->toContain('18500')->not->toContain('11122233344')->not->toContain('Babam emekli');
});

it('exports without any encrypted field', function () {
    Storage::fake('local');
    ScholarshipApplication::factory()->create(scholarshipSensitive() + ['first_name' => '+SUM(1)']);

    $names = collect(ScholarshipApplicationExporter::getColumns())->map(fn ($column) => $column->getName())->all();

    expect($names)->not->toContain(...array_keys(scholarshipSensitive()))->not->toContain('statement')->not->toContain('ip_hash');

    Livewire::actingAs(scholarshipCommittee())->test(ListScholarshipApplications::class)
        ->callAction(TestAction::make('export')->table(), data: [
            'columnMap' => collect(ScholarshipApplicationExporter::getColumns())
                ->mapWithKeys(fn ($column) => [$column->getName() => ['isEnabled' => true, 'label' => $column->getLabel()]])->all(),
        ])
        ->assertHasNoFormErrors();

    $export = Export::query()->sole();
    $csv = Storage::disk('local')->get(collect(Storage::disk('local')->allFiles($export->getFileDirectory()))->first(fn (string $f) => str_ends_with($f, '.csv')));

    expect($csv)->toContain("'+SUM(1)")->not->toContain('18500')->not->toContain('11122233344')->not->toContain('0532');
});

it('restricts permanent deletion to the super admin', function () {
    $application = ScholarshipApplication::factory()->create();
    $policy = new ScholarshipApplicationPolicy;
    $committee = scholarshipCommittee();

    expect($policy->delete($committee, $application))->toBeFalse()
        ->and($policy->forceDelete($committee, $application))->toBeFalse()
        ->and($policy->deleteAny($committee))->toBeFalse()
        ->and($policy->delete(userWithRole('super_admin'), $application))->toBeTrue()
        ->and($policy->create($committee))->toBeFalse()
        ->and($policy->reveal($committee, $application))->toBeTrue();

    Livewire::actingAs($committee)->test(ListScholarshipApplications::class)
        ->assertTableActionHidden('delete', $application);
});

it('logs exactly one view when the edit page opens, and none on a failed save', function () {
    $application = ScholarshipApplication::factory()->create();
    $committee = scholarshipCommittee();

    $component = Livewire::actingAs($committee)->test(EditScholarshipApplication::class, ['record' => $application->getKey()]);

    expect(Activity::query()->where('description', 'viewed')->count())->toBe(1);

    $component->fillForm(['status' => null])->call('save')->assertHasFormErrors(['status']);

    $log = Activity::query()->where('description', 'viewed')->sole();

    expect($log->subject?->is($application))->toBeTrue()->and($log->causer?->is($committee))->toBeTrue();
});

it('derives the revealed fields from the model\'s encrypted fields', function () {
    expect(array_keys(ScholarshipApplicationResource::revealFields()))->toBe(ScholarshipApplication::ENCRYPTED_FIELDS);
});

it('rejects a document over 10 MB and accepts one at the limit', function () {
    Storage::fake('local');
    $application = ScholarshipApplication::factory()->create();
    $pdf = scholarshipPdf();

    $application->addMediaFromString($pdf.str_repeat('0', ScholarshipApplication::DOCUMENT_MAX_KB * 1024 - strlen($pdf)))
        ->usingFileName('sinirda.pdf')->toMediaCollection('documents');

    expect(fn () => $application->addMediaFromString($pdf.str_repeat('0', ScholarshipApplication::DOCUMENT_MAX_KB * 1024 - strlen($pdf) + 1))
        ->usingFileName('buyuk.pdf')->toMediaCollection('documents'))
        ->toThrow(FileIsTooBig::class);

    expect($application->getMedia('documents'))->toHaveCount(1);

    // The collection enforces the limit itself, not only the global media-library setting.
    $accepts = $application->getMediaCollection('documents')->acceptsFile;
    $file = new File('x.pdf', ScholarshipApplication::DOCUMENT_MAX_KB * 1024 + 1, 'application/pdf');

    expect($accepts($file))->toBeFalse();

    $file->size = ScholarshipApplication::DOCUMENT_MAX_KB * 1024;

    expect($accepts($file))->toBeTrue();
});

it('shows the statement escaped on the edit page', function () {
    $application = ScholarshipApplication::factory()->create(['statement' => 'Merhaba <b>x</b> <script>alert(1)</script>']);

    Livewire::actingAs(scholarshipCommittee())->test(EditScholarshipApplication::class, ['record' => $application->getKey()])
        ->assertSee('&lt;b&gt;x&lt;/b&gt;', escape: false)
        ->assertDontSee('<b>x</b>', escape: false)
        ->assertDontSee('<script>alert(1)</script>', escape: false);
});
