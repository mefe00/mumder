<?php

use App\Import\Legacy\ImportContext;
use App\Import\Legacy\ImportPipeline;
use App\Import\Legacy\LegacyMap;
use App\Import\Legacy\Steps\ContentStep;
use App\Import\Legacy\Steps\Step;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Post;
use Carbon\CarbonImmutable;
use Database\Seeders\BoardsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Fixtures\Legacy\LegacyDatabase;
use Tests\Fixtures\Legacy\LegacySite;

function importContent(string $source, bool $dryRun = false): ImportContext
{
    $ctx = ImportContext::make($source, $dryRun);
    (new ContentStep)->run($ctx);

    return $ctx;
}

/**
 * @param  list<string>  $paths
 */
function legacyImages(array $paths): string
{
    return (string) json_encode($paths, JSON_UNESCAPED_SLASHES);
}

function flagMessages(ImportContext $ctx): string
{
    return implode("\n", array_map(fn (array $f): string => $f['owner'].' | '.$f['message'].' | '.$f['revision'], $ctx->report->flags()));
}

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    LegacyDatabase::fresh();
});

it('imports a news item with a cover and a published gallery from the other images', function () {
    $source = LegacySite::make(['uploads/haberler/a-1.webp', 'uploads/haberler/a-2.webp', 'uploads/haberler/a-3.webp']);
    $id = LegacyDatabase::content([
        'baslik' => 'Genel Kurul toplantısı yapıldı',
        'ozet_icerik' => '<div>Genel Kurul <strong>yapıldı</strong>.</div><h5>Gündem</h5><ul><li>Bir</li></ul>',
        'gorseller' => legacyImages(['uploads/haberler/a-1.webp', 'uploads/haberler/a-2.webp', 'uploads/haberler/a-3.webp']),
    ]);

    $ctx = importContent($source);

    $post = Post::query()->firstOrFail();

    expect($post->type->value)->toBe('haber')
        ->and($post->status->value)->toBe('published')
        ->and($post->title)->toBe('Genel Kurul toplantısı yapıldı')
        ->and($post->published_at?->equalTo(CarbonImmutable::parse('2026-03-07 00:00:00', 'Europe/Istanbul')))->toBeTrue()
        ->and($post->is_featured)->toBeFalse()
        ->and($post->body)->toContain('<p>')->not->toContain('<div')->not->toContain('<h5')
        ->and($post->cover_alt)->toBe('Genel Kurul toplantısı yapıldı')
        ->and($post->getFirstMedia('cover')?->getCustomProperty('legacy_path'))->toBe('uploads/haberler/a-1.webp');

    $gallery = Gallery::query()->firstOrFail();

    expect($post->gallery_id)->toBe($gallery->id)
        ->and($gallery->title)->toBe($post->title)
        ->and($gallery->status->value)->toBe('published')
        ->and($gallery->published_at?->equalTo($post->published_at))->toBeTrue()
        ->and($gallery->items)->toHaveCount(2)
        ->and($gallery->items->pluck('alt')->all())->toBe(['Genel Kurul toplantısı yapıldı – 1', 'Genel Kurul toplantısı yapıldı – 2'])
        ->and($gallery->items->pluck('sort_order')->all())->toBe([1, 2])
        ->and($gallery->items->map(fn ($item) => $item->getFirstMedia('image')?->getCustomProperty('legacy_path'))->all())
        ->toBe(['uploads/haberler/a-2.webp', 'uploads/haberler/a-3.webp']);

    expect(LegacyMap::lookup('icerikler', (string) $id, Post::class)->exists())->toBeTrue()
        ->and(LegacyMap::lookup('icerikler', "{$id}:gallery", Gallery::class)->exists())->toBeTrue()
        ->and($ctx->report->table('icerikler')->counts())->toBe(['source' => 1, 'imported' => 1, 'already_imported' => 0, 'skipped' => 0, 'failed' => 0])
        ->and($ctx->report->missingImages())->toBe([])
        ->and($ctx->referencedFiles())->toBe(['uploads/haberler/a-1.webp', 'uploads/haberler/a-2.webp', 'uploads/haberler/a-3.webp']);
});

it('does not create a gallery for a single image', function () {
    $source = LegacySite::make(['uploads/haberler/b-1.webp']);
    LegacyDatabase::content(['gorseller' => legacyImages(['uploads/haberler/b-1.webp'])]);

    importContent($source);

    expect(Post::query()->firstOrFail()->gallery_id)->toBeNull()
        ->and(Gallery::query()->count())->toBe(0);
});

it('keeps the excerpt within 300 characters', function () {
    LegacyDatabase::content(['ozet_icerik' => '<p>'.str_repeat('Derneğimiz bu yıl da çalışmalarını sürdürdü. ', 40).'</p>']);

    importContent(LegacySite::make());

    $post = Post::query()->firstOrFail();

    expect(mb_strlen((string) $post->excerpt))->toBeLessThanOrEqual(300)
        ->and($post->excerpt)->toEndWith('…')
        ->and($post->body)->toContain('Derneğimiz');
});

it('strips script from the body', function () {
    LegacyDatabase::content(['ozet_icerik' => '<p>Merhaba</p><script>alert(1)</script><p onclick="x()">Dünya</p>']);

    importContent(LegacySite::make());

    expect(Post::query()->firstOrFail()->body)->not->toContain('<script')->not->toContain('alert')->not->toContain('onclick');
});

it('flags a news item whose text shrank in cleaning', function () {
    LegacyDatabase::content(['baslik' => 'Temizlenen haber', 'ozet_icerik' => '<p>Görünür metin</p><script>gizli()</script>']);

    $ctx = importContent(LegacySite::make());

    $messages = array_filter($ctx->report->flags(), fn (array $f): bool => str_contains($f['message'], 'metin kaybı'));

    expect($messages)->toHaveCount(1)
        ->and(array_values($messages)[0]['owner'])->toContain('Temizlenen haber');
});

it('does not flag a pure markup change as lost text, whatever the sanitizer does between blocks', function (string $html) {
    LegacyDatabase::content(['baslik' => 'Temiz haber', 'ozet_icerik' => $html]);

    $ctx = importContent(LegacySite::make());

    expect(Post::query()->count())->toBe(1)
        ->and(flagMessages($ctx))->not->toContain('metin kaybı');
})->with([
    'single div' => '<div>Görünür metin</div>',
    'adjacent divs' => '<div>Görünür</div><div>metin</div>',
    'headings and lists' => '<h5>Gündem</h5><ul><li>Bir</li><li>İki</li></ul>',
    'table' => '<table><tr><td>a</td><td>b</td></tr></table>',
    'nbsp' => '<p>Görünür&nbsp;metin</p>',
]);

it('keeps a valid https link and drops # and javascript: with a flag', function (?string $link, ?string $expected, bool $flagged) {
    LegacyDatabase::content(['baglanti' => $link]);

    $ctx = importContent(LegacySite::make());

    expect(Post::query()->firstOrFail()->source_url)->toBe($expected)
        ->and(str_contains(flagMessages($ctx), 'bağlantı'))->toBe($flagged);
})->with([
    'https' => ['https://www.example.org/haber/1', 'https://www.example.org/haber/1', false],
    'hash' => ['#', null, true],
    'javascript' => ['javascript:alert(1)', null, true],
    'null' => [null, null, false],
    'empty' => ['', null, false],
]);

it('imports an inactive row as a draft', function () {
    LegacyDatabase::content(['aktif' => 0]);

    importContent(LegacySite::make());

    expect(Post::query()->firstOrFail()->status->value)->toBe('draft');
});

it('imports an event with its cover only and reports what it could not carry over', function () {
    $source = LegacySite::make(['uploads/etkinlik/e-1.webp', 'uploads/etkinlik/e-2.webp']);
    $id = LegacyDatabase::content([
        'tip' => 'Etkinlik',
        'baslik' => 'Yıllık Buluşma',
        'ozet_icerik' => '<p>Üyelerimizle buluşuyoruz.</p>',
        'gorseller' => legacyImages(['uploads/etkinlik/e-1.webp', 'uploads/etkinlik/e-2.webp']),
        'baglanti' => 'https://www.example.org/kayit',
        'yayin_tarihi' => '2026-05-10',
    ]);

    $ctx = importContent($source);

    $event = Event::query()->firstOrFail();

    expect(Post::query()->count())->toBe(0)
        ->and($event->title)->toBe('Yıllık Buluşma')
        ->and($event->starts_at->equalTo(CarbonImmutable::parse('2026-05-10 00:00:00', 'Europe/Istanbul')))->toBeTrue()
        ->and($event->ends_at)->toBeNull()
        ->and($event->location)->toBeNull()
        ->and($event->summary)->toBe('Üyelerimizle buluşuyoruz.')
        ->and($event->status->value)->toBe('published')
        ->and($event->cover_alt)->toBe('Yıllık Buluşma')
        ->and($event->getFirstMedia('cover')?->getCustomProperty('legacy_path'))->toBe('uploads/etkinlik/e-1.webp')
        ->and(Gallery::query()->count())->toBe(0)
        ->and(LegacyMap::lookup('icerikler', (string) $id, Event::class)->exists())->toBeTrue();

    $flags = flagMessages($ctx);

    expect($flags)->toContain('saat girilmeli')
        ->toContain('konum yok')
        ->toContain('uploads/etkinlik/e-2.webp')
        ->and($ctx->referencedFiles())->toBe(['uploads/etkinlik/e-1.webp', 'uploads/etkinlik/e-2.webp'])
        ->and($ctx->report->unmappedValues())->toHaveCount(1)
        ->and($ctx->report->unmappedValues()[0]['column'])->toBe('baglanti')
        ->and($ctx->report->unmappedValues()[0]['value'])->toBe('https://www.example.org/kayit');
});

it('links the duplicate candidates to the earliest one and lists the cluster in the report', function () {
    $k15 = LegacyDatabase::content(['baslik' => '30. YIL İFTARI']);
    $k16 = LegacyDatabase::content(['baslik' => '30. YIL İFTARI']);
    $k17 = LegacyDatabase::content(['baslik' => 'MÜMDER 30. YIL İFTARI']);
    $k18 = LegacyDatabase::content(['baslik' => '2026 İFTAR']);
    $other = LegacyDatabase::content(['baslik' => 'Bursiyer ve mezunlar sofrada buluştu', 'yayin_tarihi' => '2026-03-04']);

    $ctx = importContent(LegacySite::make());

    $post = fn (int $id): Post => LegacyMap::lookup('icerikler', (string) $id, Post::class)->target;
    $original = $post($k15);

    expect($original->possible_duplicate_of_id)->toBeNull()
        ->and($post($k16)->possible_duplicate_of_id)->toBe($original->id)
        ->and($post($k17)->possible_duplicate_of_id)->toBe($original->id)
        ->and($post($k18)->possible_duplicate_of_id)->toBe($original->id)
        ->and($post($other)->possible_duplicate_of_id)->toBeNull();

    $notes = implode("\n", $ctx->report->notes()['Olası mükerrer haberler'] ?? []);

    expect($notes)->toContain("#{$k15}")->toContain("#{$k16}")->toContain("#{$k17}")->toContain("#{$k18}")->not->toContain("#{$other}");
});

it('only reports a news and event pair as a duplicate candidate', function () {
    $news = LegacyDatabase::content(['baslik' => 'Yıllık Buluşma yapıldı']);
    $event = LegacyDatabase::content(['tip' => 'Etkinlik', 'baslik' => 'Yıllık Buluşma yapıldı']);

    $ctx = importContent(LegacySite::make());

    expect(Post::query()->whereNotNull('possible_duplicate_of_id')->count())->toBe(0)
        ->and(Event::query()->whereNotNull('possible_duplicate_of_id')->count())->toBe(0);

    $notes = implode("\n", $ctx->report->notes()['Olası mükerrer haberler'] ?? []);

    expect($notes)->toContain("#{$news}")->toContain("#{$event}")->toContain('yalnız raporlandı');
});

it('keeps a misspelled word as written and flags it', function () {
    LegacyDatabase::content(['baslik' => 'Toplantı', 'ozet_icerik' => '<p>Olağın genel kurul toplantısı yapıldı.</p>']);

    $ctx = importContent(LegacySite::make());

    expect(Post::query()->firstOrFail()->body)->toContain('Olağın genel kurul')
        ->and(flagMessages($ctx))->toContain("Yazım: 'Olağan' olmalı")->toContain('2. Bölüm · İçerik 5');
});

it('flags the known content issues and leaves the text alone', function () {
    LegacyDatabase::content(['baslik' => 'Türk Hava Yolları ile bursiyer yolculuğu']);
    LegacyDatabase::content(['baslik' => 'Mümder yeni dönem duyuru', 'ozet_icerik' => '<p>Mumder yaptı.</p>']);
    LegacyDatabase::content(['baslik' => 'MÜMDER toplantı', 'ozet_icerik' => '<p>MÜMDER yaptı.</p>', 'yayin_tarihi' => '2026-06-01']);

    $ctx = importContent(LegacySite::make());
    $flags = $ctx->report->flags();
    $by = fn (string $needle): array => array_values(array_filter($flags, fn (array $f): bool => str_contains($f['owner'], $needle)));

    expect(array_column($by('Türk Hava'), 'message'))->toContain('Görsel ile metin çelişiyor; editör hangisinin doğru olduğuna karar vermeli')
        ->and(array_column($by('Mümder yeni'), 'message'))->toContain('Yazım: MÜMDER', 'Tür Duyuru olabilir')
        ->and(array_column($by('MÜMDER toplantı'), 'message'))->not->toContain('Yazım: MÜMDER')
        ->and(Post::query()->where('title', 'Mümder yeni dönem duyuru')->firstOrFail()->type->value)->toBe('haber');
});

it('skips an unknown type with the reason', function () {
    DB::connection('legacy')->statement('PRAGMA ignore_check_constraints = 1');
    $id = LegacyDatabase::content(['tip' => 'Sunum']);
    DB::connection('legacy')->statement('PRAGMA ignore_check_constraints = 0');

    $ctx = importContent(LegacySite::make());

    expect(Post::query()->count())->toBe(0)
        ->and(Event::query()->count())->toBe(0)
        ->and($ctx->report->table('icerikler')->skippedRows())->toHaveKey((string) $id)
        ->and($ctx->report->table('icerikler')->skippedRows()[(string) $id])->toContain('bilinmeyen tür: Sunum');
});

it('imports a row with broken image JSON without images and flags it', function () {
    LegacyDatabase::content(['baslik' => 'Bozuk görsel alanı', 'gorseller' => '["uploads/a.webp"']);

    $ctx = importContent(LegacySite::make());

    $post = Post::query()->firstOrFail();

    expect($post->getFirstMedia('cover'))->toBeNull()
        ->and($post->gallery_id)->toBeNull()
        ->and($ctx->report->table('icerikler')->importedCount())->toBe(1)
        ->and($ctx->report->table('icerikler')->failedCount())->toBe(0)
        ->and(flagMessages($ctx))->toContain('gorseller');
});

it('lists missing and placeholder images for the new rows', function () {
    $source = LegacySite::make(['uploads/haberler/var.webp']);
    LegacyDatabase::content(['baslik' => 'Eksik görselli', 'gorseller' => legacyImages(['uploads/haberler/yok.webp', 'uploads/haberler/var.webp', 'https://placehold.co/600x400'])]);
    LegacyDatabase::content(['baslik' => 'Görselsiz', 'gorseller' => null, 'yayin_tarihi' => '2026-06-01']);

    $ctx = importContent($source);

    $reasons = array_column($ctx->report->missingImages(), 'reason', 'path');

    expect($reasons)->toMatchArray([
        'uploads/haberler/yok.webp' => 'eksik dosya',
        'https://placehold.co/600x400' => 'yer tutucu görsel vardı',
        '' => 'görsel yok',
    ])
        // The cover is missing, the second image still makes a one-item gallery.
        ->and(Post::query()->where('title', 'Eksik görselli')->firstOrFail()->getFirstMedia('cover'))->toBeNull()
        ->and(Gallery::query()->firstOrFail()->items)->toHaveCount(1);
});

it('marks a failing row as an error and goes on with the next', function () {
    LegacyDatabase::content(['baslik' => 'Bozuk tarihli', 'yayin_tarihi' => 'not-a-date']);
    LegacyDatabase::content(['baslik' => 'Sağlam haber', 'yayin_tarihi' => '2026-06-01']);

    $ctx = importContent(LegacySite::make());

    expect(Post::query()->pluck('title')->all())->toBe(['Sağlam haber'])
        ->and($ctx->report->table('icerikler')->failedCount())->toBe(1)
        ->and($ctx->report->table('icerikler')->importedCount())->toBe(1);
});

it('finds exactly the same counts, flags and images in a dry run as in a real run', function () {
    $source = LegacySite::make(['uploads/haberler/a-1.webp', 'uploads/haberler/a-2.webp', 'uploads/etkinlik/e-1.webp']);
    LegacyDatabase::content(['baslik' => '30. YIL İFTARI', 'gorseller' => legacyImages(['uploads/haberler/a-1.webp', 'uploads/haberler/a-2.webp'])]);
    LegacyDatabase::content(['baslik' => '30. YIL İFTARI', 'gorseller' => legacyImages(['uploads/haberler/yok.webp'])]);
    LegacyDatabase::content(['baslik' => 'MÜMDER 30. YIL İFTARI', 'baglanti' => '#', 'ozet_icerik' => '<p>Olağın toplantı</p><script>x()</script>']);
    LegacyDatabase::content(['baslik' => 'Başka haber', 'gorseller' => '[bozuk', 'yayin_tarihi' => '2026-06-01']);
    LegacyDatabase::content(['tip' => 'Etkinlik', 'baslik' => 'Yıllık Buluşma', 'baglanti' => 'https://www.example.org', 'gorseller' => legacyImages(['uploads/etkinlik/e-1.webp', 'uploads/etkinlik/e-2.webp']), 'yayin_tarihi' => '2026-07-01']);

    app()->instance(ImportPipeline::class, new class extends ImportPipeline
    {
        public function steps(): array
        {
            return [new ContentStep];
        }
    });

    $this->seed(BoardsSeeder::class);

    $this->artisan('mumder:import', ['--dry-run' => true, '--source' => $source])->assertExitCode(0);

    expect(Post::query()->count())->toBe(0)
        ->and(Event::query()->count())->toBe(0)
        ->and(Gallery::query()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBe([]);

    $this->artisan('mumder:import', ['--source' => $source])->assertExitCode(0);

    expect(Post::query()->count())->toBe(4)
        ->and(Event::query()->count())->toBe(1);

    $files = collect(Storage::disk('local')->allFiles('import-reports'));
    $dry = (string) Storage::disk('local')->get((string) $files->first(fn (string $f): bool => str_ends_with($f, '-dry-run.md')));
    $real = (string) Storage::disk('local')->get((string) $files->first(fn (string $f): bool => ! str_ends_with($f, '-dry-run.md')));

    $section = fn (string $md, string $heading): string => preg_match('/^## '.preg_quote($heading, '/').'\n(.*?)(?=\n## |\z)/ms', $md, $m) === 1 ? $m[1] : '';
    $tableRow = fn (string $md): string => preg_match('/^\| icerikler \|.*$/m', $md, $m) === 1 ? $m[0] : '';

    expect($tableRow($dry))->toBe('| icerikler | 5 | 5 | 0 | 0 | 0 |')
        ->and($tableRow($real))->toBe($tableRow($dry));

    foreach (['Eksik görseller', 'İşaretler', 'Eşlenmeyen değerler', 'Olası mükerrer haberler'] as $heading) {
        expect($section($dry, $heading))->not->toBe('')
            ->and($section($real, $heading))->toBe($section($dry, $heading));
    }
});

it('is a Step', function () {
    expect(new ContentStep)->toBeInstanceOf(Step::class);
});
