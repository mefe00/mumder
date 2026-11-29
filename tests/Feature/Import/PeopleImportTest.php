<?php

use App\Import\Legacy\ImportPipeline;
use App\Import\Legacy\LegacyMap;
use App\Import\Legacy\Steps\PeopleStep;
use App\Import\Legacy\Steps\Step;
use App\Models\Person;
use Database\Seeders\BoardsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Tests\Fixtures\Legacy\LegacyDatabase;
use Tests\Fixtures\Legacy\LegacySite;

/**
 * Runs only the people step, so other steps cannot add to the numbers.
 */
function bindPeopleOnlyPipeline(): void
{
    app()->instance(ImportPipeline::class, new class extends ImportPipeline
    {
        /** @return list<Step> */
        public function steps(): array
        {
            return [new PeopleStep];
        }
    });
}

function latestReport(bool $dry = false): string
{
    $disk = Storage::disk('local');
    $files = collect($disk->allFiles('import-reports'))
        ->filter(fn (string $file): bool => str_ends_with($file, '-dry-run.md') === $dry)
        ->sort()
        ->values();

    return (string) $disk->get((string) $files->last());
}

function reportSection(string $markdown, string $heading): string
{
    return preg_match('/^## '.preg_quote($heading, '/').'\n(.*?)(?=\n## |\z)/ms', $markdown, $m) === 1 ? $m[1] : '';
}

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    LegacyDatabase::fresh();
    $this->seed(BoardsSeeder::class);
    Activity::query()->delete();
    $this->source = LegacySite::make(['image/Kurumsal/İl-Temsilciligi/a.webp']);
    bindPeopleOnlyPipeline();
});

/** Three people: a real file, a placehold.co address, and no image and no biography. */
function seedThreePeople(): void
{
    LegacyDatabase::person([
        'ad_soyad' => 'Ayşe Örnek',
        'gorsel_yolu' => 'image/Kurumsal/İl-Temsilciligi/a.webp',
        'biyografi' => '<p>Örnek biyografi.</p>',
    ]);
    LegacyDatabase::person([
        'ad_soyad' => 'Burak Deneme',
        'gorsel_yolu' => 'https://placehold.co/400x400?text=BD',
        'biyografi' => '<div>İkinci biyografi.</div>',
    ]);
    LegacyDatabase::person(['ad_soyad' => 'Cemre Kurgu']);
}

it('creates a person for every old row with the photo, alt text and biography', function () {
    seedThreePeople();

    $this->artisan('mumder:import', ['--source' => $this->source])->assertExitCode(0);

    expect(Person::withTrashed()->count())->toBe(3);

    $first = Person::query()->where('name', 'Ayşe Örnek')->firstOrFail();
    $photo = $first->getFirstMedia('photo');

    expect($photo)->not->toBeNull()
        ->and($photo->getCustomProperty('legacy_path'))->toBe('image/Kurumsal/İl-Temsilciligi/a.webp')
        ->and($first->photo_alt)->toBe('Ayşe Örnek')
        ->and($first->bio)->toContain('Örnek biyografi.');

    $second = Person::query()->where('name', 'Burak Deneme')->firstOrFail();
    $third = Person::query()->where('name', 'Cemre Kurgu')->firstOrFail();

    expect($second->getFirstMedia('photo'))->toBeNull()
        ->and($second->photo_alt)->toBeNull()
        ->and($second->bio)->toBe('<p>İkinci biyografi.</p>')
        ->and($third->getFirstMedia('photo'))->toBeNull()
        ->and($third->bio)->toBeNull()
        ->and($first->is_founder)->toBeFalse()
        ->and($first->title)->toBeNull();

    $report = latestReport();

    expect($report)->toContain('yer tutucu görsel vardı', 'görsel yok', 'biyografi boş');
});

it('writes the source label and the old ids into the report owner', function () {
    LegacyDatabase::person(['ad_soyad' => 'Ayşe Örnek', 'kaynak_dataset_id' => 'yonetim-kurulu.presidentData', 'kaynak_id' => 'abc']);

    $this->artisan('mumder:import', ['--source' => $this->source])->assertExitCode(0);

    expect(latestReport())->toContain('uyeler #1 · yonetim-kurulu.presidentData · abc');
});

it('puts an inactive person in the trash', function () {
    LegacyDatabase::person(['ad_soyad' => 'Pasif Kişi', 'aktif' => 0]);

    $this->artisan('mumder:import', ['--source' => $this->source])->assertExitCode(0);

    $person = Person::withTrashed()->where('name', 'Pasif Kişi')->firstOrFail();

    expect($person->trashed())->toBeTrue()
        ->and(Person::query()->count())->toBe(0);
});

it('drops an unsafe social link and reports it', function () {
    LegacyDatabase::person([
        'ad_soyad' => 'Bağlantılı Kişi',
        'twitter_url' => 'javascript:alert(1)',
        'instagram_url' => 'https://instagram.com/ornek',
        'facebook_url' => '',
    ]);

    $this->artisan('mumder:import', ['--source' => $this->source])->assertExitCode(0);

    $person = Person::query()->firstOrFail();

    expect($person->x_url)->toBeNull()
        ->and($person->instagram_url)->toBe('https://instagram.com/ornek')
        ->and($person->facebook_url)->toBeNull();

    $flags = reportSection(latestReport(), 'İşaretler');

    expect($flags)->toContain('twitter_url', 'javascript:alert(1)')
        ->and($flags)->not->toContain('facebook_url')
        ->and($flags)->not->toContain('instagram_url');
});

it('keeps an all caps name as it is and flags it', function () {
    LegacyDatabase::person(['ad_soyad' => 'EMRE KAPLAN']);

    $this->artisan('mumder:import', ['--source' => $this->source])->assertExitCode(0);

    expect(Person::query()->firstOrFail()->name)->toBe('EMRE KAPLAN')
        ->and(latestReport())->toContain('büyük harfli isim');
});

it('keeps two spellings of one name as two people and flags them', function () {
    LegacyDatabase::person(['ad_soyad' => 'Mert AYDOĞAN']);
    LegacyDatabase::person(['ad_soyad' => 'MERT AYDOĞAN']);
    LegacyDatabase::person(['ad_soyad' => 'Başka Kişi']);

    $this->artisan('mumder:import', ['--source' => $this->source])->assertExitCode(0);

    expect(Person::query()->count())->toBe(3);

    $flags = reportSection(latestReport(), 'İşaretler');

    expect(substr_count($flags, 'olası aynı kişi'))->toBe(2)
        ->and($flags)->toContain('Mert AYDOĞAN (uyeler #1)', 'MERT AYDOĞAN (uyeler #2)')
        ->and($flags)->not->toContain('Başka Kişi (uyeler #3)');
});

it('reports phone, country and e-mail of someone who is not a country representative', function () {
    $id = LegacyDatabase::person(['ad_soyad' => 'Telefonlu Kişi', 'telefon' => '0555 000 00 00', 'ulke' => 'ALMANYA', 'eposta' => 'a@example.org']);
    LegacyDatabase::role($id, 'il-temsilciligi', ['unvan' => 'Bolu İl Temsilcisi']);
    $rep = LegacyDatabase::person(['ad_soyad' => 'Ülke Temsilcisi', 'telefon' => '0090 111', 'ulke' => 'PAKİSTAN', 'eposta' => 'b@example.org']);
    LegacyDatabase::role($rep, 'ulke-temsilciligi');

    $this->artisan('mumder:import', ['--source' => $this->source])->assertExitCode(0);

    $unmapped = reportSection(latestReport(), 'Eşlenmeyen değerler');

    expect($unmapped)->toContain('Telefonlu Kişi', 'telefon: 0555 000 00 00', 'ulke: ALMANYA', 'eposta: a@example.org')
        ->and($unmapped)->not->toContain('Ülke Temsilcisi');
});

it('flags a biography whose text was lost in cleaning', function () {
    LegacyDatabase::person(['ad_soyad' => 'Betikli Kişi', 'biyografi' => '<p>Merhaba</p><script>alert(1)</script>']);

    $this->artisan('mumder:import', ['--source' => $this->source])->assertExitCode(0);

    $person = Person::query()->firstOrFail();

    expect($person->bio)->not->toContain('script')
        ->and(latestReport())->toContain('metin kaybı');
});

it('does not touch anything on a second run and counts three already imported', function () {
    seedThreePeople();

    $this->artisan('mumder:import', ['--source' => $this->source])->assertExitCode(0);

    $photos = DB::table('media')->count();

    $this->artisan('mumder:import', ['--source' => $this->source])->assertExitCode(0);

    expect(Person::withTrashed()->count())->toBe(3)
        ->and(DB::table('media')->count())->toBe($photos)
        ->and(latestReport())->toContain('| uyeler | 3 | 0 | 3 | 0 | 0 |');
});

it('keeps an edited, trashed or deleted person as it is on a second run', function () {
    $a = LegacyDatabase::person(['ad_soyad' => 'Düzenlenecek']);
    LegacyDatabase::person(['ad_soyad' => 'Çöpe Atılacak']);
    LegacyDatabase::person(['ad_soyad' => 'Silinecek']);

    $this->artisan('mumder:import', ['--source' => $this->source])->assertExitCode(0);

    Person::query()->where('name', 'Düzenlenecek')->firstOrFail()->update(['name' => 'Editörün Verdiği Ad']);
    Person::query()->where('name', 'Çöpe Atılacak')->firstOrFail()->delete();
    Person::query()->where('name', 'Silinecek')->firstOrFail()->forceDelete();
    DB::connection('legacy')->table('uyeler')->where('id', $a)->update(['ad_soyad' => 'Kaynakta Değişti']);

    $this->artisan('mumder:import', ['--source' => $this->source])->assertExitCode(0);

    expect(Person::withTrashed()->count())->toBe(2)
        ->and(Person::query()->where('name', 'Editörün Verdiği Ad')->exists())->toBeTrue()
        ->and(Person::onlyTrashed()->where('name', 'Çöpe Atılacak')->exists())->toBeTrue();

    $report = latestReport();

    expect($report)->toContain('panelden silinmiş, yeniden oluşturulmadı')
        ->and($report)->toContain("Kaynakta değişmiş, güncellenmedi · {$a}");
});

it('reports the same counts and missing images in a dry run as in a real run', function () {
    seedThreePeople();
    LegacyDatabase::person(['ad_soyad' => 'Dosyası Eksik', 'gorsel_yolu' => 'image/yok.webp']);
    LegacyDatabase::person(['ad_soyad' => 'Uzak Görselli', 'gorsel_yolu' => 'https://example.org/x.png']);
    $existing = Person::factory()->create(['name' => 'Önceden Aktarılmış']);
    $oldId = LegacyDatabase::person(['ad_soyad' => 'Önceden Aktarılmış', 'gorsel_yolu' => 'image/yok-onemsiz.webp']);
    LegacyMap::record('uyeler', (string) $oldId, $existing, 'h');

    $this->artisan('mumder:import', ['--dry-run' => true, '--source' => $this->source])->assertExitCode(0);

    expect(Person::query()->count())->toBe(1)
        ->and(Storage::disk('public')->allFiles())->toBe([]);

    $this->artisan('mumder:import', ['--source' => $this->source])->assertExitCode(0);

    $dry = latestReport(dry: true);
    $real = latestReport();
    $row = fn (string $md): string => preg_match('/^\| uyeler \|.*$/m', $md, $m) === 1 ? $m[0] : '';

    expect($row($dry))->toBe('| uyeler | 6 | 5 | 1 | 0 | 0 |')
        ->and($row($real))->toBe($row($dry))
        ->and(reportSection($dry, 'Eksik görseller'))->not->toBe('')
        ->and(reportSection($dry, 'Eksik görseller'))->toBe(reportSection($real, 'Eksik görseller'))
        ->and(reportSection($real, 'Eksik görseller'))->not->toContain('Önceden')
        ->and(reportSection($dry, 'İşaretler'))->toBe(reportSection($real, 'İşaretler'))
        ->and(reportSection($dry, 'Eşlenmeyen değerler'))->toBe(reportSection($real, 'Eşlenmeyen değerler'))
        ->and(Person::query()->count())->toBe(6);
});
