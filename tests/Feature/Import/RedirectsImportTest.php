<?php

use App\Import\Legacy\ImportContext;
use App\Import\Legacy\LegacyMap;
use App\Import\Legacy\LegacyUrls;
use App\Import\Legacy\Steps\RedirectsStep;
use App\Models\Page;
use App\Models\Redirect;
use Database\Seeders\BoardsSeeder;
use Database\Seeders\SiteStructureSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Tests\Fixtures\Legacy\LegacyDatabase;
use Tests\Fixtures\Legacy\LegacySite;

function runRedirects(bool $dryRun = false): ImportContext
{
    $ctx = ImportContext::make(LegacySite::path(), $dryRun);
    (new RedirectsStep)->run($ctx);

    return $ctx;
}

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    LegacyDatabase::fresh();
    $this->seed(BoardsSeeder::class);
    $this->seed(SiteStructureSeeder::class);
    Activity::query()->delete();
    LegacySite::make();
});

it('redirects the old static pages to the new ones with 301', function () {
    runRedirects();

    $this->get('/tarihcemiz.html')->assertRedirect('/hakkimizda/tarihcemiz')->assertStatus(301);
    $this->get('/index.html')->assertRedirect('/')->assertStatus(301);
    $this->get('/kurucu-uyeler.html')->assertRedirect('/hakkimizda/kurucularimiz-ve-onceki-donem-baskanlarimiz');
    $this->get('/eski-baskanlar.html')->assertRedirect('/hakkimizda/kurucularimiz-ve-onceki-donem-baskanlarimiz');
    $this->get('/downloads/mumder-logo-seti.rar')->assertRedirect('/logo-ve-basin-kiti');
    $this->get('/kurum.html')->assertRedirect('/mezunlar/anlasmali-kurumlar');
    $this->get('/istisare.html')->assertRedirect('/hakkimizda/istisare-kurulu');
    $this->get('/iletisim.html')->assertRedirect('/iletisim');
});

it('creates one row per mapped url, all with 301', function () {
    $ctx = runRedirects();

    expect(Redirect::query()->count())->toBe(count(LegacyUrls::PAGES))
        ->and(Redirect::query()->where('status_code', '!=', 301)->count())->toBe(0)
        ->and($ctx->report->table('redirects')->counts())->toBe([
            'source' => count(LegacyUrls::PAGES), 'imported' => count(LegacyUrls::PAGES),
            'already_imported' => 0, 'skipped' => 0, 'failed' => 0,
        ]);
});

it('matches the capital letters of /Projeler.html exactly', function () {
    runRedirects();

    expect(Redirect::query()->where('from_path', '/Projeler.html')->exists())->toBeTrue();

    $this->get('/Projeler.html')->assertRedirect('/faaliyetler/projeler')->assertStatus(301);
    $this->get('/projeler.html')->assertNotFound();
});

it('leaves a redirect an editor created for the same path alone and reports it', function () {
    Redirect::create(['from_path' => '/burs.html', 'to_path' => '/burs/burs-programi', 'status_code' => 301]);

    $ctx = runRedirects();

    $row = Redirect::query()->where('from_path', '/burs.html')->sole();

    expect($row->to_path)->toBe('/burs/burs-programi')
        ->and(Redirect::query()->count())->toBe(count(LegacyUrls::PAGES))
        ->and($ctx->report->table('redirects')->skippedRows()['/burs.html'])->toBe('panelde farklı hedef var: /burs/burs-programi')
        ->and(LegacyMap::lookup('redirects', '/burs.html', Redirect::class)->isNew())->toBeTrue();
});

it('skips a redirect the editor made even when it has the same target', function () {
    Redirect::create(['from_path' => '/burs.html', 'to_path' => '/burs', 'status_code' => 301]);

    $ctx = runRedirects();

    expect($ctx->report->table('redirects')->skippedRows())->toHaveKey('/burs.html')
        ->and(Redirect::query()->count())->toBe(count(LegacyUrls::PAGES));
});

it('skips both rows of a page that was trashed', function () {
    Page::query()->where('slug', 'logo-ve-basin-kiti')->firstOrFail()->delete();

    $ctx = runRedirects();
    $table = $ctx->report->table('redirects');

    expect($table->skippedRows())->toHaveKeys(['/kurumsal-kimlik.html', '/downloads/mumder-logo-seti.rar'])
        ->and($table->skippedCount())->toBe(2)
        ->and(Redirect::query()->count())->toBe(count(LegacyUrls::PAGES) - 2);

    $this->get('/kurumsal-kimlik.html')->assertNotFound();
});

it('skips a row whose page does not exist at all', function () {
    Page::withTrashed()->where('slug', 'burs')->forceDelete();

    $ctx = runRedirects();

    expect($ctx->report->table('redirects')->skippedRows())->toHaveKey('/burs.html');
});

it('does not add anything on a second run', function () {
    runRedirects();
    $count = Redirect::query()->count();

    $second = runRedirects();

    expect(Redirect::query()->count())->toBe($count)
        ->and($second->report->table('redirects')->counts())->toBe([
            'source' => count(LegacyUrls::PAGES), 'imported' => 0,
            'already_imported' => count(LegacyUrls::PAGES), 'skipped' => 0, 'failed' => 0,
        ]);
});

it('does not bring back a redirect the editor deleted', function () {
    runRedirects();
    Redirect::query()->where('from_path', '/burs.html')->firstOrFail()->delete();

    $ctx = runRedirects();

    expect(Redirect::query()->where('from_path', '/burs.html')->exists())->toBeFalse()
        ->and($ctx->report->table('redirects')->skippedRows())->toHaveKey('/burs.html');
});

it('reports a row the redirect rules refuse as a failure and goes on', function () {
    // /faaliyetler/projeler is already the source of another redirect: /Projeler.html would chain.
    Redirect::create(['from_path' => '/faaliyetler/projeler', 'to_path' => '/baska', 'status_code' => 301]);

    $ctx = runRedirects();
    $table = $ctx->report->table('redirects');

    expect($table->failedRows())->toHaveKey('/Projeler.html')
        ->and($table->failedCount())->toBe(1)
        ->and(Redirect::query()->where('from_path', '/tarihcemiz.html')->exists())->toBeTrue();
});

it('writes nothing in a dry run and counts and reports exactly like a real run', function () {
    Redirect::create(['from_path' => '/burs.html', 'to_path' => '/burs/burs-programi', 'status_code' => 301]);
    Page::query()->where('slug', 'logo-ve-basin-kiti')->firstOrFail()->delete();
    $before = Redirect::query()->count();

    $writes = [];
    DB::listen(function ($query) use (&$writes): void {
        if (preg_match('/^\s*(insert|update|delete|replace)\b/i', $query->sql) === 1) {
            $writes[] = $query->sql;
        }
    });

    $dry = runRedirects(true);

    expect($writes)->toBe([])
        ->and(Redirect::query()->count())->toBe($before);

    $real = runRedirects();

    expect($dry->report->table('redirects')->counts())->toBe($real->report->table('redirects')->counts())
        ->and($dry->report->table('redirects')->skippedRows())->toBe($real->report->table('redirects')->skippedRows())
        ->and($dry->report->notes())->toBe($real->report->notes())
        ->and($real->report->table('redirects')->importedCount())->toBeGreaterThan(0);
});

it('lists the paths that are deliberately not redirected', function () {
    $ctx = runRedirects();

    $lines = collect($ctx->report->notes())->flatten()->implode("\n");

    expect($lines)->toContain('/admin/**')
        ->and($lines)->toContain('/sayfa.php')
        ->and($lines)->toContain('/js/**')
        ->and($lines)->toContain('/lib/**')
        ->and($lines)->toContain('/config/**');
});

it('records every redirect in the ledger under the redirects table', function () {
    runRedirects();

    $lookup = LegacyMap::lookup('redirects', '/tarihcemiz.html', Redirect::class);

    expect($lookup->exists())->toBeTrue()
        ->and($lookup->target)->toBeInstanceOf(Redirect::class);
});
