<?php

use App\Filament\Resources\Newsletters\Pages\CreateNewsletter;
use App\Filament\Resources\Newsletters\Pages\EditNewsletter;
use App\Filament\Resources\Newsletters\Pages\ListNewsletters;
use App\Models\Newsletter;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileUnacceptableForCollection;

function newsletterPdf(string $name = 'bulten.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n");
}

function validNewsletterData(array $overrides = []): array
{
    return [
        'title' => 'MÜMDER Bülteni 12. Sayı',
        'issue_date' => '2026-03-15',
        'pdf' => [newsletterPdf()],
        ...$overrides,
    ];
}

it('lets the editor manage and the viewer only read newsletters', function () {
    $newsletter = Newsletter::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(ListNewsletters::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$newsletter])
        ->assertActionVisible('create');

    $viewer = userWithRole('izleyici');
    Livewire::actingAs($viewer)->test(ListNewsletters::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$newsletter])
        ->assertActionHidden('create');

    $this->actingAs($viewer)->get('/panel/newsletters/create')->assertForbidden();
    $this->actingAs($viewer)->get("/panel/newsletters/{$newsletter->id}/edit")->assertForbidden();
    $this->actingAs($viewer)->get("/panel/newsletters/{$newsletter->id}")->assertOk();
});

it('validates the required newsletter fields', function () {
    Storage::fake('public');

    Livewire::actingAs(userWithRole('editor'))->test(CreateNewsletter::class)
        ->fillForm(['title' => null, 'issue_date' => null, 'pdf' => null])
        ->call('create')
        ->assertHasFormErrors(['title' => 'required', 'issue_date' => 'required', 'pdf' => 'required']);
});

it('creates a newsletter with its PDF', function () {
    Storage::fake('public');
    Storage::fake('local');

    Livewire::actingAs(userWithRole('editor'))->test(CreateNewsletter::class)
        ->fillForm(validNewsletterData())
        ->call('create')
        ->assertHasNoFormErrors();

    $newsletter = Newsletter::query()->firstOrFail();

    expect($newsletter->title)->toBe('MÜMDER Bülteni 12. Sayı')
        ->and($newsletter->issue_date->toDateString())->toBe('2026-03-15')
        ->and($newsletter->getFirstMedia('pdf'))->not->toBeNull()
        ->and($newsletter->getFirstMedia('pdf')->mime_type)->toBe('application/pdf');
});

it('rejects a non-PDF upload in the form', function () {
    Storage::fake('public');
    Storage::fake('local');

    Livewire::actingAs(userWithRole('editor'))->test(CreateNewsletter::class)
        ->fillForm(validNewsletterData(['pdf' => [UploadedFile::fake()->createWithContent('bulten.pdf', 'Bu bir duz metin dosyasidir.')]]))
        ->call('create')
        ->assertHasFormErrors(['pdf']);

    Livewire::actingAs(userWithRole('editor'))->test(CreateNewsletter::class)
        ->fillForm(validNewsletterData(['pdf' => [UploadedFile::fake()->image('kapak.png')]]))
        ->call('create')
        ->assertHasFormErrors(['pdf']);

    expect(Newsletter::query()->count())->toBe(0);
});

it('accepts only PDF files up to 20 MB in the upload field', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateNewsletter::class)
        ->assertFormComponentExists('pdf', fn (SpatieMediaLibraryFileUpload $field): bool => $field->getAcceptedFileTypes() === ['application/pdf']
            && $field->getMaxSize() === 20480);
});

it('refuses a non-PDF file in the pdf collection on the model as well', function () {
    Storage::fake('public');
    Storage::fake('local');
    $newsletter = Newsletter::factory()->create();
    $path = tempnam(sys_get_temp_dir(), 'bulten');
    file_put_contents($path, 'duz metin, pdf degil');

    expect(fn () => $newsletter->addMedia($path)->usingFileName('bulten.pdf')->toMediaCollection('pdf'))
        ->toThrow(FileUnacceptableForCollection::class);

    expect($newsletter->getFirstMedia('pdf'))->toBeNull();
});

it('requires alt text when a cover image is given', function () {
    Storage::fake('public');
    Storage::fake('local');

    Livewire::actingAs(userWithRole('editor'))->test(CreateNewsletter::class)
        ->fillForm(validNewsletterData(['cover' => [UploadedFile::fake()->image('kapak.png')], 'cover_alt' => null]))
        ->call('create')
        ->assertHasFormErrors(['cover_alt' => 'required']);
});

it('filters newsletters by year', function () {
    $old = Newsletter::factory()->create(['issue_date' => '2024-05-01']);
    $recent = Newsletter::factory()->create(['issue_date' => '2026-02-01']);

    Livewire::actingAs(userWithRole('editor'))->test(ListNewsletters::class)
        ->filterTable('year', '2024')
        ->assertCanSeeTableRecords([$old])
        ->assertCanNotSeeTableRecords([$recent]);
});

it('searches newsletters by title', function () {
    $match = Newsletter::factory()->create(['title' => 'Kış Bülteni']);
    $other = Newsletter::factory()->create(['title' => 'Yaz Sayısı']);

    Livewire::actingAs(userWithRole('editor'))->test(ListNewsletters::class)
        ->searchTable('Kış')
        ->assertCanSeeTableRecords([$match])
        ->assertCanNotSeeTableRecords([$other]);
});

it('moves a newsletter to the trash and restores it', function () {
    $newsletter = Newsletter::factory()->create();
    $editor = userWithRole('editor');

    Livewire::actingAs($editor)->test(EditNewsletter::class, ['record' => $newsletter->getKey()])
        ->callAction(DeleteAction::class);

    expect($newsletter->fresh()->trashed())->toBeTrue();

    Livewire::actingAs($editor)->test(ListNewsletters::class)
        ->assertCanNotSeeTableRecords([$newsletter])
        ->filterTable('trashed', 0)
        ->assertCanSeeTableRecords([$newsletter])
        ->callAction(TestAction::make('restore')->table($newsletter));

    expect($newsletter->fresh()->trashed())->toBeFalse();
});
