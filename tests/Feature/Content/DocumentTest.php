<?php

use App\Enums\DocumentCategory;
use App\Filament\Resources\Documents\Pages\CreateDocument;
use App\Filament\Resources\Documents\Pages\EditDocument;
use App\Filament\Resources\Documents\Pages\ListDocuments;
use App\Models\Document;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileUnacceptableForCollection;

function documentPdf(string $name = 'tuzuk.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n");
}

function documentZip(string $name = 'logo.zip'): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'zip');
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::OVERWRITE);
    $zip->addFromString('logo.txt', 'icerik');
    $zip->close();

    return UploadedFile::fake()->createWithContent($name, (string) file_get_contents($path));
}

function validDocumentData(array $overrides = []): array
{
    return [
        'category' => 'tuzuk',
        'title' => 'Dernek Tüzüğü',
        'year' => 2024,
        'file' => [documentPdf()],
        ...$overrides,
    ];
}

it('lets the editor manage and the viewer only read documents', function () {
    $document = Document::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(ListDocuments::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$document])
        ->assertActionVisible('create');

    $viewer = userWithRole('izleyici');
    Livewire::actingAs($viewer)->test(ListDocuments::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$document])
        ->assertActionHidden('create');

    $this->actingAs($viewer)->get('/panel/documents/create')->assertForbidden();
    $this->actingAs($viewer)->get("/panel/documents/{$document->id}/edit")->assertForbidden();
    $this->actingAs($viewer)->get("/panel/documents/{$document->id}")->assertOk();
});

it('validates the required document fields', function () {
    Storage::fake('public');

    Livewire::actingAs(userWithRole('editor'))->test(CreateDocument::class)
        ->fillForm(['category' => null, 'title' => null, 'file' => null])
        ->call('create')
        ->assertHasFormErrors(['category' => 'required', 'title' => 'required', 'file' => 'required']);
});

it('has the category labels from the specification', function () {
    expect(collect(DocumentCategory::cases())->mapWithKeys(fn ($c) => [$c->value => $c->getLabel()])->all())
        ->toBe([
            'tuzuk' => 'Tüzük',
            'faaliyet_raporu' => 'Faaliyet Raporu',
            'kamu_yarari_belgesi' => 'Kamu Yararı Belgesi',
            'basin_kiti' => 'Logo ve Basın Kiti',
            'diger' => 'Diğer',
        ]);
});

it('creates a document with a PDF and with a ZIP file', function () {
    Storage::fake('public');
    Storage::fake('local');
    $editor = userWithRole('editor');

    Livewire::actingAs($editor)->test(CreateDocument::class)
        ->fillForm(validDocumentData())
        ->call('create')
        ->assertHasNoFormErrors();

    Livewire::actingAs($editor)->test(CreateDocument::class)
        ->fillForm(validDocumentData([
            'category' => 'basin_kiti',
            'title' => 'Logo paketi',
            'year' => null,
            'file' => [documentZip()],
        ]))
        ->call('create')
        ->assertHasNoFormErrors();

    $pdf = Document::query()->where('title', 'Dernek Tüzüğü')->firstOrFail();
    $zip = Document::query()->where('title', 'Logo paketi')->firstOrFail();

    expect($pdf->category)->toBe(DocumentCategory::Charter)
        ->and($pdf->year)->toBe(2024)
        ->and($pdf->fileType())->toBe('PDF')
        ->and($zip->year)->toBeNull()
        ->and($zip->fileType())->toBe('ZIP');
});

it('rejects files that are neither PDF nor ZIP', function () {
    Storage::fake('public');
    Storage::fake('local');

    Livewire::actingAs(userWithRole('editor'))->test(CreateDocument::class)
        ->fillForm(validDocumentData(['file' => [UploadedFile::fake()->createWithContent('betik.pdf', 'MZ not a pdf')]]))
        ->call('create')
        ->assertHasFormErrors(['file']);

    expect(Document::query()->count())->toBe(0);
});

it('accepts only PDF and ZIP files up to 50 MB in the upload field', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateDocument::class)
        ->assertFormComponentExists('file', fn (SpatieMediaLibraryFileUpload $field): bool => $field->getAcceptedFileTypes() === ['application/pdf', 'application/zip', 'application/x-zip-compressed']
            && $field->getMaxSize() === 51200);
});

it('refuses a disallowed file type in the file collection on the model as well', function () {
    Storage::fake('public');
    Storage::fake('local');
    $document = Document::factory()->create();
    $path = tempnam(sys_get_temp_dir(), 'belge');
    file_put_contents($path, 'duz metin');

    expect(fn () => $document->addMedia($path)->usingFileName('belge.pdf')->toMediaCollection('file'))
        ->toThrow(FileUnacceptableForCollection::class);
});

it('validates the year range', function () {
    Storage::fake('public');

    Livewire::actingAs(userWithRole('editor'))->test(CreateDocument::class)
        ->fillForm(validDocumentData(['year' => 1800]))
        ->call('create')
        ->assertHasFormErrors(['year']);
});

it('filters documents by category and year', function () {
    $charter = Document::factory()->create(['category' => DocumentCategory::Charter, 'year' => 2020]);
    $report = Document::factory()->create(['category' => DocumentCategory::ActivityReport, 'year' => 2023]);

    Livewire::actingAs(userWithRole('editor'))->test(ListDocuments::class)
        ->filterTable('category', 'tuzuk')
        ->assertCanSeeTableRecords([$charter])
        ->assertCanNotSeeTableRecords([$report]);

    Livewire::actingAs(userWithRole('editor'))->test(ListDocuments::class)
        ->filterTable('year', '2023')
        ->assertCanSeeTableRecords([$report])
        ->assertCanNotSeeTableRecords([$charter]);
});

it('shows the file type of the attached file in the list', function () {
    Storage::fake('public');
    Storage::fake('local');
    $document = Document::factory()->create();
    $path = sys_get_temp_dir().'/belge-'.uniqid().'.pdf';
    file_put_contents($path, "%PDF-1.4\n%%EOF\n");
    $document->addMedia($path)->toMediaCollection('file');

    Livewire::actingAs(userWithRole('editor'))->test(ListDocuments::class)
        ->assertTableColumnStateSet('file_type', 'PDF', $document);
});

it('moves a document to the trash and restores it', function () {
    $document = Document::factory()->create();
    $editor = userWithRole('editor');

    Livewire::actingAs($editor)->test(EditDocument::class, ['record' => $document->getKey()])
        ->callAction(DeleteAction::class);

    expect($document->fresh()->trashed())->toBeTrue();

    Livewire::actingAs($editor)->test(ListDocuments::class)
        ->assertCanNotSeeTableRecords([$document])
        ->filterTable('trashed', 0)
        ->assertCanSeeTableRecords([$document])
        ->callAction(TestAction::make('restore')->table($document));

    expect($document->fresh()->trashed())->toBeFalse();
});
