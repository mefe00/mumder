<?php

use App\Import\Legacy\LegacySchema;
use App\Import\Legacy\LegacyUrls;
use App\Models\Alumnus;
use App\Models\BoardMember;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Models\Page;
use App\Models\PartnerInstitution;
use App\Models\Person;
use App\Models\Post;
use App\Models\Project;
use App\Models\Redirect;
use App\Models\Representative;
use Database\Seeders\BoardsSeeder;
use Database\Seeders\SiteStructureSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\Fixtures\Legacy\LegacyDatabase;
use Tests\Fixtures\Legacy\LegacySite;

/**
 * The whole importer over one fixture that has every old category, both content types, the static pages
 * and the images. All names are made up. Helper names start with "fullImport" so they cannot clash with
 * the helpers of the other import test files (Pest loads them into one process).
 */

/** The old site's file tree: images, originals, one orphan upload and the static pages. */
function fullImportFiles(): array
{
    $kurum = <<<'HTML'
<!DOCTYPE html><html lang="tr"><head><meta charset="UTF-8"></head><body>
<div class="card"><img loading="lazy"src="image/Anlasmali-Kurumlar/ornek-klinik.webp" alt="x" />
<span class="discount-badge">%25 İndirim</span><div class="card-title">Örnek Klinik</div>
<div class="card-subtitle">Sağlık</div><div class="card-details">Tüm muayenelerde geçerlidir.</div></div>
<div class="card"><img src="image/Anlasmali-Kurumlar/yok.webp" alt="x" />
<div class="card-title">Örnek Kafe</div><div class="card-subtitle">Yeme &amp; İçme</div>
<div class="card-details">Şubelerde geçerlidir.</div></div>
</body></html>
HTML;

    $projeler = <<<'HTML'
<!DOCTYPE html><html lang="tr"><head><meta charset="UTF-8"></head><body>
<div class="project-card"><div class="project-tag">Eğitim</div>
<h3 class="project-title">Örnek Burs Projesi</h3><span class="project-slogan">“Örnek slogan.”</span>
<p class="project-description">Öğrencilere destek oluyoruz.</p>
<span class="project-meta">Burs</span><a href="#pledge-section" class="support-btn">Destek Ol</a></div>
<div class="project-card"><h3 class="project-title">Örnek Buluşma Projesi</h3>
<span class="project-slogan">"Örnek bağ."</span><p class="project-description">Mezunlar buluşuyor.</p></div>
<section id="pledge-section"><h2>Taahhüt</h2></section>
</body></html>
HTML;

    $tarihce = <<<'HTML'
<!DOCTYPE html><html lang="tr"><head><meta charset="UTF-8"></head><body>
<div class="tarihce-container"><h1 class="main-title">Tarihçemiz</h1>
<div class="history-text">Örnek dernek 1990 yılında kuruldu.<br><br>2005 yılında merkez açıldı.</div></div>
</body></html>
HTML;

    $degerler = '<!DOCTYPE html><html lang="tr"><head><meta charset="UTF-8"></head><body>'
        .'<div class="value-card"><h3>Dayanışma</h3><p>Birlikte güçlüyüz.</p></div>'
        .'<div class="value-card"><h3>Eğitim</h3><p>Her öğrenciye destek.</p></div></body></html>';

    $baskan = <<<'HTML'
<!DOCTYPE html><html lang="tr"><head><meta charset="UTF-8"></head><body>
<div class="message-text"><p>Sevgili üyelerimiz, 2018 yılından beri yoldayız.</p><p>Örnek Başkan</p></div>
</body></html>
HTML;

    return [
        'image/Kurumsal/Yonetim/aylin.webp',
        'image/Kurumsal/İl-Temsilciligi/hale.webp',
        'uploads/uyeler/cemre.jpg',
        'uploads/uyeler/yetim.png',
        'uploads/haberler/genel-kurul-1.webp',
        'uploads/haberler/genel-kurul-2.webp',
        'uploads/haberler/genel-kurul-3.webp',
        'uploads/haberler/iftar.webp',
        'uploads/etkinlik/bulusma-1.webp',
        'uploads/etkinlik/bulusma-2.webp',
        'uploads/_originals/ornek-1.jpeg',
        'uploads/_originals/alt/ornek-2.png',
        'image/Anlasmali-Kurumlar/ornek-klinik.webp',
        'kurum.html' => $kurum,
        'Projeler.html' => $projeler,
        'tarihcemiz.html' => $tarihce,
        'degerlerimiz.html' => $degerler,
        'baskanmesaj.html' => $baskan,
    ];
}

/**
 * Fills the legacy database: at least one person for every category (13 people, 15 role rows), one trashed
 * person, unknown category, a role of a missing person, 4 news items (one with a gallery, two duplicate
 * candidates, one draft) and one event.
 */
function fullImportLegacyRows(): void
{
    $president = LegacyDatabase::person([
        'kaynak_dataset_id' => 'yonetim-kurulu.presidentData',
        'ad_soyad' => 'Aylin Demirtaş',
        'gorsel_yolu' => 'image/Kurumsal/Yonetim/aylin.webp',
        'biyografi' => '<div>Birinci paragraf.</div><div>İkinci paragraf.</div>',
        'ulke' => 'Almanya', 'telefon' => '+49 000 000', 'eposta' => 'aylin@example.com',
        'twitter_url' => 'https://x.com/aylin',
        'instagram_url' => 'https://instagram.com/aylin',
        'facebook_url' => 'https://facebook.com/aylin',
    ]);
    $member = LegacyDatabase::person([
        'ad_soyad' => 'Burak Yıldırım',
        'gorsel_yolu' => 'https://placehold.co/400x400?text=BY',
        'facebook_url' => 'javascript:alert(1)',
    ]);
    $audit = LegacyDatabase::person([
        'kaynak_dataset_id' => 'denetim-kurulu', 'ad_soyad' => 'Cemre Aksoy', 'gorsel_yolu' => 'uploads/uyeler/cemre.jpg',
        'biyografi' => '<p>Denetçi.</p>',
    ]);
    $advisor = LegacyDatabase::person(['kaynak_dataset_id' => 'istisare', 'ad_soyad' => 'Deniz Karaca']);
    $former = LegacyDatabase::person(['kaynak_dataset_id' => 'eski-baskanlar', 'ad_soyad' => 'Ege Polat']);
    $rector = LegacyDatabase::person([
        'kaynak_dataset_id' => 'rektorlerimiz', 'ad_soyad' => 'Fulya Tunç',
        'gorsel_yolu' => 'image/Kurumsal/Rektorlerimiz/fulya.webp',
    ]);
    $founder = LegacyDatabase::person(['kaynak_dataset_id' => 'kurucu-uyeler', 'ad_soyad' => 'GÖKHAN ŞAHİN']);
    $province = LegacyDatabase::person([
        'kaynak_dataset_id' => 'il-temsilciligi', 'ad_soyad' => 'Hale Erdem',
        'gorsel_yolu' => 'image/Kurumsal/İl-Temsilciligi/hale.webp',
    ]);
    $sameName = LegacyDatabase::person(['kaynak_dataset_id' => 'il-temsilciligi', 'ad_soyad' => 'Hale Erdem']);
    $country = LegacyDatabase::person([
        'kaynak_dataset_id' => 'ulke-temsilciligi', 'ad_soyad' => 'İlker Duman',
        'ulke' => 'Almanya', 'telefon' => '+49 111 111', 'eposta' => 'ilker@example.com',
    ]);
    $alumnus = LegacyDatabase::person(['kaynak_dataset_id' => 'eski-mezunlarimiz', 'ad_soyad' => 'Jale Özkan']);
    $inactive = LegacyDatabase::person(['ad_soyad' => 'Kaan Bulut', 'aktif' => 0]);
    $unknown = LegacyDatabase::person(['ad_soyad' => 'Lale Aydın']);

    LegacyDatabase::role($president, 'yonetim-kurulu', ['unvan' => 'Yönetim Kurulu Başkanı', 'sira_no' => 5]);
    LegacyDatabase::role($member, 'yonetim-kurulu', ['unvan' => 'Başkan Yardımcısı', 'sira_no' => 2]);
    LegacyDatabase::role($audit, 'denetim-kurulu', ['unvan' => 'Denetim Kurulu Başkanı', 'sira_no' => 1]);
    LegacyDatabase::role($advisor, 'istisare', ['unvan' => 'İstişare Heyeti Başkanı', 'sira_no' => 1]);
    LegacyDatabase::role($former, 'eski-baskanlar', ['donem' => '2010 - 2014 | 2016 - Günümüz', 'sira_no' => 1]);
    LegacyDatabase::role($former, 'kurucu-uyeler', ['unvan' => 'Kurucu Üye']);
    LegacyDatabase::role($rector, 'rektorlerimiz', ['unvan' => 'Rektör', 'donem' => '1998 - 2004', 'sira_no' => 3]);
    LegacyDatabase::role($founder, 'kurucu-uyeler', ['unvan' => 'Kurucu Üye ve Onursal Başkan']);
    LegacyDatabase::role($province, 'il-temsilciligi', ['unvan' => 'Balıkesir İl Temsilcisi', 'sira_no' => 4]);
    LegacyDatabase::role($sameName, 'il-temsilciligi', ['unvan' => 'Çorum Bölge Sorumlusu', 'sira_no' => 5]);
    LegacyDatabase::role($country, 'ulke-temsilciligi', ['sira_no' => 2]);
    LegacyDatabase::role($alumnus, 'eski-mezunlarimiz', ['unvan' => 'Makine Mühendisi', 'sira_no' => 6]);
    LegacyDatabase::role($inactive, 'yonetim-kurulu', ['unvan' => 'Üye', 'sira_no' => 9]);
    LegacyDatabase::role($unknown, 'baska-bir-kategori', ['unvan' => 'Üye']);
    LegacyDatabase::role(9999, 'yonetim-kurulu', ['unvan' => 'Üye']);

    LegacyDatabase::content([
        'baslik' => 'Genel Kurul toplantısı yapıldı',
        'ozet_icerik' => '<div>Genel Kurul <strong>yapıldı</strong>.</div><h5>Gündem</h5><ul><li>Bir</li></ul>',
        'gorseller' => (string) json_encode(['uploads/haberler/genel-kurul-1.webp', 'uploads/haberler/genel-kurul-2.webp', 'uploads/haberler/genel-kurul-3.webp']),
        'baglanti' => 'https://example.com/genel-kurul',
        'yayin_tarihi' => '2026-02-10',
    ]);
    LegacyDatabase::content([
        'baslik' => 'Burs duyurusu yayımlandı',
        'ozet_icerik' => '<p>Başvurular açıldı.</p>',
        'gorseller' => (string) json_encode(['uploads/haberler/yok.webp']),
        'baglanti' => 'javascript:alert(1)',
        'yayin_tarihi' => '2026-02-20',
        'aktif' => 0,
    ]);
    LegacyDatabase::content([
        'baslik' => 'İftar yemeği düzenlendi',
        'ozet_icerik' => '<p>İftar yemeğinde buluştuk.</p>',
        'gorseller' => (string) json_encode(['uploads/haberler/iftar.webp']),
        'yayin_tarihi' => '2026-03-07',
    ]);
    LegacyDatabase::content([
        'baslik' => 'Geleneksel iftar yemeği düzenlendi',
        'ozet_icerik' => '<p>Geleneksel iftar yemeğinde buluştuk.</p>',
        'yayin_tarihi' => '2026-03-07',
    ]);
    LegacyDatabase::content([
        'tip' => 'Etkinlik',
        'baslik' => 'Yıllık mezun buluşması',
        'ozet_icerik' => '<p>Mezunlar bir araya geliyor.</p>',
        'gorseller' => (string) json_encode(['uploads/etkinlik/bulusma-1.webp', 'uploads/etkinlik/bulusma-2.webp']),
        'baglanti' => 'https://example.com/etkinlik',
        'yayin_tarihi' => '2026-05-01',
    ]);
}

/**
 * Runs mumder:import and returns the exit code, the write queries seen on the default and the legacy
 * connection, and the markdown report this run wrote.
 *
 * @return array{exit: int, defaultWrites: list<string>, legacyWrites: list<string>, report: string}
 */
function fullImportRun(string $source, bool $dryRun): array
{
    $defaultWrites = [];
    $legacyWrites = [];

    DB::listen(function ($query) use (&$defaultWrites, &$legacyWrites): void {
        if (preg_match('/^\s*(insert|update|delete|replace|create|alter|drop|truncate)\b/i', $query->sql) !== 1) {
            return;
        }

        if ($query->connectionName === 'legacy') {
            $legacyWrites[] = $query->sql;
        } else {
            $defaultWrites[] = $query->sql;
        }
    });

    $options = ['--source' => $source, ...($dryRun ? ['--dry-run' => true] : [])];
    $exit = test()->artisan('mumder:import', $options)->run();

    $disk = Storage::disk('local');
    $files = collect($disk->allFiles('import-reports'))
        ->filter(fn (string $file): bool => str_ends_with($file, '-dry-run.md') === $dryRun)
        ->sort()
        ->values();

    return [
        'exit' => $exit,
        'defaultWrites' => $defaultWrites,
        'legacyWrites' => $legacyWrites,
        'report' => (string) $disk->get((string) $files->last()),
    ];
}

/**
 * The table of the "Özet" section: name => [source, imported, already imported, skipped, failed].
 *
 * @return array<string, array{source: int, imported: int, already: int, skipped: int, failed: int}>
 */
function fullImportTable(string $markdown): array
{
    preg_match_all('/^\| (\w+) \| (\d+) \| (\d+) \| (\d+) \| (\d+) \| (\d+) \|$/m', $markdown, $rows, PREG_SET_ORDER);

    $table = [];

    foreach ($rows as $row) {
        $table[$row[1]] = ['source' => (int) $row[2], 'imported' => (int) $row[3], 'already' => (int) $row[4], 'skipped' => (int) $row[5], 'failed' => (int) $row[6]];
    }

    return $table;
}

/** @return array<string, int> */
function fullImportModelCounts(): array
{
    return [
        'people' => Person::withTrashed()->count(),
        'board_members' => BoardMember::query()->count(),
        'representatives' => Representative::withTrashed()->count(),
        'alumni' => Alumnus::withTrashed()->count(),
        'posts' => Post::withTrashed()->count(),
        'events' => Event::withTrashed()->count(),
        'galleries' => Gallery::withTrashed()->count(),
        'gallery_items' => GalleryItem::query()->count(),
        'partners' => PartnerInstitution::withTrashed()->count(),
        'projects' => Project::withTrashed()->count(),
        'redirects' => Redirect::query()->count(),
        'media' => Media::query()->count(),
        'legacy_map' => DB::table('legacy_map')->count(),
    ];
}

/** What the report must say per table; the same numbers in a dry run ("Aktarılacak") and a real run ("Aktarılan"). */
const FULL_IMPORT_EXPECTED = [
    'uyeler' => ['source' => 13, 'imported' => 13, 'already' => 0, 'skipped' => 0, 'failed' => 0],
    // 15 source rows: 13 import (one of them splits into two terms = 14), the unknown category and the missing person are skipped.
    'uyelik_gorev' => ['source' => 15, 'imported' => 14, 'already' => 0, 'skipped' => 2, 'failed' => 0],
    'icerikler' => ['source' => 5, 'imported' => 5, 'already' => 0, 'skipped' => 0, 'failed' => 0],
    'html' => ['source' => 7, 'imported' => 7, 'already' => 0, 'skipped' => 0, 'failed' => 0],
    'redirects' => ['source' => 22, 'imported' => 22, 'already' => 0, 'skipped' => 0, 'failed' => 0],
    'files' => ['source' => 2, 'imported' => 2, 'already' => 0, 'skipped' => 0, 'failed' => 0],
];

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    LegacyDatabase::fresh();
    $this->seed(BoardsSeeder::class);
    $this->seed(SiteStructureSeeder::class);
    Activity::query()->delete(); // the seeders logged; only what the import writes counts

    fullImportLegacyRows();
    $this->source = LegacySite::make(fullImportFiles());
    $this->redirectsBefore = Redirect::query()->count();
});

it('has a filled value in the fixture for every mapped legacy column', function () {
    $checked = 0;

    foreach (LegacySchema::COLUMNS as $table => $columns) {
        foreach ($columns as $column => $mapping) {
            if ($mapping !== 'mapped') {
                continue;
            }

            $filled = DB::connection('legacy')->table($table)->pluck($column)
                ->contains(fn (mixed $value): bool => $value !== null && trim((string) $value) !== '');

            expect($filled)->toBeTrue("{$table}.{$column} has no filled value in the fixture");
            $checked++;
        }
    }

    // Guards the guard: the loop really ran over the mapped columns.
    expect($checked)->toBe(collect(LegacySchema::COLUMNS)->flatten()->filter(fn (string $m): bool => $m === 'mapped')->count())
        ->and($checked)->toBeGreaterThan(20);

    // "aktif" is filled by both values, so the trashed and the live path both run.
    expect(DB::connection('legacy')->table('uyeler')->where('aktif', 0)->exists())->toBeTrue()
        ->and(DB::connection('legacy')->table('uyeler')->where('aktif', 1)->exists())->toBeTrue()
        ->and(DB::connection('legacy')->table('icerikler')->where('aktif', 0)->exists())->toBeTrue()
        ->and(DB::connection('legacy')->table('icerikler')->where('aktif', 1)->exists())->toBeTrue();
});

it('writes nothing in a dry run and reports what would be imported', function () {
    $before = fullImportModelCounts();
    $publicBefore = Storage::disk('public')->allFiles();
    $privateBefore = Storage::disk('local')->allFiles();

    $dry = fullImportRun($this->source, dryRun: true);

    expect($dry['exit'])->toBe(0)
        ->and($dry['defaultWrites'])->toBe([])
        ->and($dry['legacyWrites'])->toBe([])
        ->and(fullImportModelCounts())->toBe($before)
        ->and(Storage::disk('public')->allFiles())->toBe($publicBefore)
        ->and(Activity::query()->count())->toBe(0)
        // The only file written is the report itself.
        ->and(array_values(array_diff(Storage::disk('local')->allFiles(), $privateBefore)))->toHaveCount(1)
        ->and($dry['report'])->toContain('Kuru çalıştırma')->toContain('Aktarılacak')
        ->and(fullImportTable($dry['report']))->toBe(FULL_IMPORT_EXPECTED);
});

it('imports for real what the dry run announced, table by table', function () {
    $dry = fullImportRun($this->source, dryRun: true);
    $real = fullImportRun($this->source, dryRun: false);

    expect($dry['exit'])->toBe(0)
        ->and($real['exit'])->toBe(0)
        ->and($real['legacyWrites'])->toBe([])
        // Guards the listener: a real run does write to the default connection.
        ->and(count($real['defaultWrites']))->toBeGreaterThan(100)
        ->and($real['report'])->toContain('Gerçek çalıştırma')->not->toContain('Aktarılacak')
        // "Aktarılacak" of the dry run equals "Aktarılan" of the real run in every table...
        ->and(fullImportTable($real['report']))->toBe(fullImportTable($dry['report']))->toBe(FULL_IMPORT_EXPECTED);

    // ...and so does everything else the report lists (missing images, flags, unmapped values, notes).
    $afterSummary = fn (string $md): string => str_replace('Aktarılacak', 'Aktarılan', (string) substr($md, (int) strpos($md, '## Özet')));

    expect($afterSummary($real['report']))->toBe($afterSummary($dry['report']));

    // One ledger row per imported row, except: the files step keeps no ledger, and a news gallery has its own row.
    $table = fullImportTable($real['report']);
    $imported = array_sum(array_map(fn (array $row): int => $row['imported'], array_diff_key($table, ['files' => true])));

    expect(DB::table('legacy_map')->count())->toBe($imported + Gallery::query()->count())
        ->and(DB::table('legacy_map')->count())->toBe(62);

    // A single summary entry, with the counts of the report.
    $summaries = Activity::query()->get();

    expect($summaries)->toHaveCount(1)
        ->and($summaries[0]->description)->toBe('Eski siteden içerik aktarıldı')
        ->and($summaries[0]->properties->toArray())->toMatchArray(array_map(
            fn (array $row): array => ['source' => $row['source'], 'imported' => $row['imported'], 'already_imported' => $row['already'], 'skipped' => $row['skipped'], 'failed' => $row['failed']],
            $table,
        ));

    expect(fullImportModelCounts())->toBe([
        'people' => 13,
        'board_members' => 8,
        'representatives' => 3,
        'alumni' => 1,
        'posts' => 4,
        'events' => 1,
        'galleries' => 1,
        'gallery_items' => 2,
        'partners' => 2,
        'projects' => 2,
        'redirects' => $this->redirectsBefore + count(LegacyUrls::PAGES),
        // 3 person photos, news: cover + 2 gallery items + 1 cover, event cover, partner logo.
        'media' => 9,
        'legacy_map' => 62,
    ]);
});

it('maps every category into the right new records', function () {
    fullImportRun($this->source, dryRun: false);

    $person = fn (string $name): Person => Person::withTrashed()->where('name', $name)->firstOrFail();

    $president = BoardMember::query()->where('person_id', $person('Aylin Demirtaş')->id)->firstOrFail();

    expect($president->board->slug)->toBe('yonetim-kurulu')
        ->and($president->is_chair)->toBeTrue()
        ->and($president->sort_order)->toBe(0)
        ->and($president->role)->toBe('Yönetim Kurulu Başkanı')
        ->and($person('Aylin Demirtaş')->x_url)->toBe('https://x.com/aylin')
        ->and($person('Aylin Demirtaş')->bio)->toContain('<p>Birinci paragraf.')->not->toContain('<div')
        ->and($person('Aylin Demirtaş')->getFirstMedia('photo')?->getCustomProperty('legacy_path'))->toBe('image/Kurumsal/Yonetim/aylin.webp')
        ->and($person('Aylin Demirtaş')->photo_alt)->toBe('Aylin Demirtaş')
        // Invalid link is dropped, the person comes without a placeholder photo.
        ->and($person('Burak Yıldırım')->facebook_url)->toBeNull()
        ->and($person('Burak Yıldırım')->getFirstMedia('photo'))->toBeNull()
        ->and($person('Kaan Bulut')->trashed())->toBeTrue()
        ->and($person('Ege Polat')->is_founder)->toBeTrue()
        ->and($person('GÖKHAN ŞAHİN')->title)->toBe('Kurucu Üye ve Onursal Başkan')
        ->and($person('Ege Polat')->title)->toBeNull();

    $terms = BoardMember::query()->where('person_id', $person('Ege Polat')->id)->orderBy('term_start')->get();

    expect($terms)->toHaveCount(2)
        ->and([$terms[0]->term_start, $terms[0]->term_end])->toBe([2010, 2014])
        ->and([$terms[1]->term_start, $terms[1]->term_end])->toBe([2016, null])
        ->and($terms->every(fn (BoardMember $member): bool => $member->is_chair && $member->role === 'Başkan'))->toBeTrue();

    $rector = BoardMember::query()->where('person_id', $person('Fulya Tunç')->id)->firstOrFail();

    expect($rector->board->slug)->toBe('rektorlerimiz')
        ->and($rector->role)->toBe('Rektör')
        ->and([$rector->term_start, $rector->term_end])->toBe([1998, 2004])
        ->and(BoardMember::query()->whereHas('board', fn ($q) => $q->where('slug', 'denetim-kurulu'))->firstOrFail()->is_chair)->toBeTrue()
        ->and(BoardMember::query()->whereHas('board', fn ($q) => $q->where('slug', 'istisare-kurulu'))->firstOrFail()->is_chair)->toBeTrue();

    $reps = Representative::query()->orderBy('sort_order')->get();

    expect($reps->pluck('location_name')->all())->toBe(['Almanya', 'Balıkesir', 'Çorum Bölge Sorumlusu'])
        ->and($reps[0]->scope->value)->toBe('ulke')
        ->and($reps[0]->contact_phone)->toBe('+49 111 111')
        ->and($reps[0]->contact_email)->toBe('ilker@example.com')
        ->and($reps[1]->scope->value)->toBe('il')
        ->and(Alumnus::query()->firstOrFail()->current_position)->toBe('Makine Mühendisi')
        ->and(Alumnus::query()->firstOrFail()->is_featured)->toBeTrue();
});

it('maps news, events, the gallery, duplicate candidates and the static pages', function () {
    fullImportRun($this->source, dryRun: false);

    $post = Post::query()->where('title', 'Genel Kurul toplantısı yapıldı')->firstOrFail();
    $gallery = Gallery::query()->firstOrFail();

    expect($post->type->value)->toBe('haber')
        ->and($post->status->value)->toBe('published')
        ->and($post->source_url)->toBe('https://example.com/genel-kurul')
        ->and($post->published_at?->setTimezone('Europe/Istanbul')->format('Y-m-d H:i'))->toBe('2026-02-10 00:00')
        ->and($post->getFirstMedia('cover')?->getCustomProperty('legacy_path'))->toBe('uploads/haberler/genel-kurul-1.webp')
        ->and($post->gallery_id)->toBe($gallery->id)
        ->and($gallery->items()->orderBy('sort_order')->pluck('alt')->all())->toBe(['Genel Kurul toplantısı yapıldı – 1', 'Genel Kurul toplantısı yapıldı – 2']);

    $draft = Post::query()->where('title', 'Burs duyurusu yayımlandı')->firstOrFail();

    expect($draft->status->value)->toBe('draft')
        ->and($draft->source_url)->toBeNull()
        ->and($draft->getFirstMedia('cover'))->toBeNull();

    $original = Post::query()->where('title', 'İftar yemeği düzenlendi')->firstOrFail();
    $copy = Post::query()->where('title', 'Geleneksel iftar yemeği düzenlendi')->firstOrFail();

    expect($copy->possible_duplicate_of_id)->toBe($original->id)
        ->and($original->possible_duplicate_of_id)->toBeNull()
        ->and(Post::query()->whereNotNull('possible_duplicate_of_id')->count())->toBe(1);

    $event = Event::query()->firstOrFail();

    expect($event->title)->toBe('Yıllık mezun buluşması')
        ->and($event->getFirstMedia('cover')?->getCustomProperty('legacy_path'))->toBe('uploads/etkinlik/bulusma-1.webp')
        ->and($event->starts_at->setTimezone('Europe/Istanbul')->format('Y-m-d H:i'))->toBe('2026-05-01 00:00');

    expect(PartnerInstitution::query()->orderBy('sort_order')->pluck('name')->all())->toBe(['Örnek Klinik', 'Örnek Kafe'])
        ->and(PartnerInstitution::query()->where('name', 'Örnek Klinik')->firstOrFail()->getFirstMedia('logo'))->not->toBeNull()
        ->and(Project::query()->pluck('status')->map(fn ($status) => $status->value)->unique()->all())->toBe(['draft'])
        ->and(Page::query()->where('slug', 'tarihcemiz')->firstOrFail()->body)->toContain('1990')->not->toContain('İçerik hazırlanıyor')
        ->and(Page::query()->where('slug', 'degerlerimiz')->firstOrFail()->body)->toContain('Dayanışma')
        ->and(Page::query()->where('slug', 'baskandan-mesaj')->firstOrFail()->body)->toContain('Sevgili üyelerimiz');

    // The originals are copied to the private disk, never to the public one.
    expect(Storage::disk('local')->exists('legacy-originals/ornek-1.jpeg'))->toBeTrue()
        ->and(Storage::disk('local')->exists('legacy-originals/alt/ornek-2.png'))->toBeTrue()
        ->and(collect(Storage::disk('public')->allFiles())->contains(fn (string $file): bool => str_contains($file, 'legacy-originals')))->toBeFalse();
});

it('lists what an editor has to look at in the report', function () {
    $report = fullImportRun($this->source, dryRun: false)['report'];

    expect($report)
        // missing images with their reasons
        ->toContain('yer tutucu görsel vardı', 'eksik dosya', 'görsel yok')
        ->toContain('Burak Yıldırım', 'Fulya Tunç')
        // flags
        ->toContain('büyük harfli isim', 'olası aynı kişi', 'Hale Erdem', 'Tür Duyuru olabilir', 'il adı unvandan ayrılamadı')
        ->toContain('Etkinlikte galeri yok, görsel aktarılmadı: uploads/etkinlik/bulusma-2.webp')
        // unmapped values, skipped rows, notes
        ->toContain('bilinmeyen kategori: baska-bir-kategori')
        ->toContain('kişi aktarılmamış (uye_id 9999)')
        ->toContain('## Olası mükerrer haberler')
        ->toContain('## Yetim dosyalar')
        ->toContain('uploads/uyeler/yetim.png')
        ->toMatch('/^## Eşlenmeyen değerler$/m');

    // Only the file nothing points at is an orphan; the photo a person uses is not.
    preg_match('/^## Yetim dosyalar\n(.*?)(?=\n## |\z)/ms', $report, $orphans);

    expect($orphans[1] ?? '')->toContain('uploads/uyeler/yetim.png')->not->toContain('cemre.jpg')->not->toContain('_originals');
});

it('redirects the old addresses once everything is imported', function () {
    fullImportRun($this->source, dryRun: false);

    $this->get('/tarihcemiz.html')->assertStatus(301)->assertRedirect('/hakkimizda/tarihcemiz');
    $this->get('/kurum.html')->assertStatus(301)->assertRedirect('/mezunlar/anlasmali-kurumlar');

    $media = Person::query()->where('name', 'Hale Erdem')->whereHas('media')->firstOrFail()->getFirstMedia('photo');

    $this->get('/image/Kurumsal/%C4%B0l-Temsilciligi/hale.webp')->assertStatus(301)->assertRedirect($media->getUrl());
});

it('imports nothing the second time and leaves every count as it was', function () {
    $first = fullImportRun($this->source, dryRun: false);
    $afterFirst = fullImportModelCounts();
    $media = Media::query()->pluck('id')->all();

    $second = fullImportRun($this->source, dryRun: false);
    $table = fullImportTable($second['report']);

    expect($first['exit'])->toBe(0)
        ->and($second['exit'])->toBe(0)
        // The only write of a run that found nothing new is the summary entry.
        ->and(array_values(array_filter($second['defaultWrites'], fn (string $sql): bool => ! str_contains($sql, 'activity_log'))))->toBe([])
        ->and(array_map(fn (array $row): int => $row['imported'], $table))->toBe(array_fill_keys(array_keys(FULL_IMPORT_EXPECTED), 0))
        ->and(array_map(fn (array $row): int => $row['failed'], $table))->toBe(array_fill_keys(array_keys(FULL_IMPORT_EXPECTED), 0))
        ->and(fullImportModelCounts())->toBe($afterFirst)
        ->and(Media::query()->pluck('id')->all())->toBe($media)
        // Everything the first run wrote is "already imported" now, what was skipped stays skipped.
        ->and($table['uyeler']['already'])->toBe(13)
        ->and($table['uyelik_gorev']['already'])->toBe(14)
        ->and($table['icerikler']['already'])->toBe(5)
        ->and($table['html']['already'])->toBe(7)
        ->and($table['redirects']['already'])->toBe(22)
        ->and($table['files']['already'])->toBe(2)
        ->and($second['report'])->not->toContain('Kaynakta değişmiş');
});
