<?php

use App\Enums\ProjectStatus;
use App\Enums\PublishStatus;
use App\Import\Legacy\HtmlSource;
use App\Import\Legacy\ImportContext;
use App\Import\Legacy\ImportPipeline;
use App\Import\Legacy\LegacyMap;
use App\Import\Legacy\Steps\StaticHtmlStep;
use App\Import\Legacy\Steps\Step;
use App\Models\Page;
use App\Models\PartnerInstitution;
use App\Models\Project;
use Database\Seeders\BoardsSeeder;
use Database\Seeders\SiteStructureSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\Fixtures\Legacy\LegacyDatabase;
use Tests\Fixtures\Legacy\LegacySite;

const REVIEW_FLAG = 'İngilizce ad; Türkçe ad ve güncel durum ★ müşteriden. Girilince yayımlayın';
const NEW_TEXT_FLAG = 'Yeni metin bekleniyor (revizyon listesi)';

/** Shortened copy of the real kurum.html: the missing space before src is on purpose. */
function kurumHtml(string $extraCard = ''): string
{
    return <<<'HTML'
<!DOCTYPE html>
<html lang="tr"><head><meta charset="UTF-8"><title>Anlaşmalı Kurumlar</title><style>.card{color:red}</style></head>
<body>
<div class="cards-grid">
  <div class="card">
    <div class="img-wrapper">
      <span class="discount-badge">%25 İndirim</span>
      <img loading="lazy"src="image/Anlasmali-Kurumlar/medipol.webp" alt="Medipol Hastaneleri" />
    </div>
    <div class="card-title">Medipol Hastaneleri</div>
    <div class="card-subtitle">Sağlık Hizmetleri</div>
    <div class="card-details">
      İstanbul genelinde geçerlidir. Tüm muayenelerde %25 indirim.
    </div>
  </div>
  <div class="card">
    <div class="img-wrapper">
      <span class="discount-badge">%50 İndirim</span>
      <img loading="lazy"src="image/Anlasmali-Kurumlar/melita.webp" alt="Melita Cafe" />
    </div>
    <div class="card-title">Melita Cafe</div>
    <div class="card-subtitle">Yeme &amp; İçme</div>
    <div class="card-details">4. Levent ve Kavacık şubelerinde geçerlidir.</div>
  </div>
HTML.$extraCard.<<<'HTML'
</div>
</body></html>
HTML;
}

function projelerHtml(): string
{
    return <<<'HTML'
<!DOCTYPE html>
<html lang="tr"><head><meta charset="UTF-8"></head><body>
<div class="projects-grid">
  <div class="project-card">
    <div class="project-tag">Eğitim &amp; Burs</div>
    <div class="project-image-wrapper">
      <div class="project-image" style="background-image:url('image/Projeler/ogrenci-destek.webp')"></div>
    </div>
    <div class="project-content">
      <h3 class="project-title">EduSupport – Burs Köprüsü</h3>
      <span class="project-slogan">“Geleceğe yatırım, öğrenciye destek.”</span>
      <p class="project-description">
MÜMDER olarak öğrencilerimizin eğitim yolculuğunu destekliyoruz.          </p>
      <div class="project-footer">
        <span class="project-meta"><i class="fas fa-hand-holding-heart"></i> Burs Desteği</span>
        <a href="#pledge-section" class="support-btn">Destek Ol <i class="fas fa-arrow-right"></i></a>
      </div>
    </div>
  </div>
  <div class="project-card">
    <div class="project-tag">Kulüp &amp; Sosyal</div>
    <div class="project-image-wrapper">
      <div class="project-image" style="background-image:url('image/Projeler/dernek.webp')"></div>
    </div>
    <div class="project-content">
      <h3 class="project-title">Mezun Buluşmaları</h3>
      <span class="project-slogan">"Köklü bağlar."</span>
      <p class="project-description">Mezunlar bir araya geliyor.</p>
      <div class="project-footer">
        <span class="project-meta"><i class="fas fa-users"></i> Topluluk</span>
        <a href="#pledge-section" class="support-btn">Destek Ol</a>
      </div>
    </div>
  </div>
</div>
<section id="pledge-section"><h2>Taahhüt</h2></section>
</body></html>
HTML;
}

function tarihceHtml(): string
{
    return <<<'HTML'
<!DOCTYPE html>
<html lang="tr"><head><meta charset="UTF-8">
<style>.title{font-family:'Orbitron',sans-serif}</style></head>
<body>
<div class="tarihce-container">
  <div class="particles"><div class="particle"></div><div class="particle"></div></div>
  <button class="back-button" onclick="window.history.back()"><i class="fas fa-arrow-left"></i></button>
  <div class="content">
    <h1 class="main-title" style="font-family:Orbitron">Tarihçemiz</h1>
    <div class="history-card">
      <div class="history-text" style="font-family:Orbitron">
        MÜMDER 1994 yılında resmî kimliğine kavuşmuştur.
        <br><br>
        2003 yılında Aksaray'da merkez açılmıştır.
      </div>
    </div>
  </div>
</div>
</body></html>
HTML;
}

function degerHtml(): string
{
    $cards = '';

    foreach (['Eğitime Destek', 'Dayanışma ve Aidiyet', 'Toplumsal Katkı', 'Vizyonerlik', 'Medeniyetimize Bağlılık'] as $i => $title) {
        $cards .= '<div class="value-card"><i class="fas fa-landmark"></i><h3>'.$title.'</h3><p>Metin '.($i + 1).'.</p></div>';
    }

    return '<!DOCTYPE html><html lang="tr"><head><meta charset="UTF-8"><style>.value-card{color:red}</style></head><body><main class="values-grid">'.$cards.'</main></body></html>';
}

function baskanHtml(string $year = '2018'): string
{
    return <<<HTML
<!DOCTYPE html>
<html lang="tr"><head><meta charset="UTF-8"><style>.message-text p{color:red}</style></head>
<body>
<div class="president-image-container"><img loading="lazy"src="image/Anasayfa/baskan.webp" alt="MÜMDER Başkanı"></div>
<div class="message-text">
<p>

Marmara Üniversitesi Mezun ve Mensupları Derneği, köklü bir geçmişin izinden yürümektedir.

{$year} yılında kamu yararı statüsü kazanmış bir mezun derneği olmanın bilinci ile hareket ediyoruz.

Sevgi, saygı ve muhabbetlerimle…
</p>

<p>Örnek Başkan</p>
</div>
</body></html>
HTML;
}

/** @return array<string, string> a full source tree with every file the step reads */
function fullSite(): array
{
    return [
        'kurum.html' => kurumHtml(),
        'Projeler.html' => projelerHtml(),
        'tarihcemiz.html' => tarihceHtml(),
        'degerlerimiz.html' => degerHtml(),
        'baskanmesaj.html' => baskanHtml(),
        'image/Anlasmali-Kurumlar/medipol.webp' => 'x',
    ];
}

function staticSite(?array $files = null): string
{
    $files ??= fullSite();

    // Images are real 2x2 files; everything else is written as given.
    $list = [];
    foreach ($files as $path => $content) {
        if (str_ends_with($path, '.webp')) {
            $list[] = $path;
        } else {
            $list[$path] = $content;
        }
    }

    return LegacySite::make($list);
}

function runStatic(string $source, bool $dryRun = false): ImportContext
{
    $ctx = ImportContext::make($source, $dryRun);
    (new StaticHtmlStep)->run($ctx);

    return $ctx;
}

/** Only the static step, so other steps cannot interfere. */
function bindStaticPipeline(): void
{
    app()->instance(ImportPipeline::class, new class extends ImportPipeline
    {
        public function __construct() {}

        /** @return list<Step> */
        public function steps(): array
        {
            return [new StaticHtmlStep];
        }
    });
}

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    LegacyDatabase::fresh();
    $this->seed(BoardsSeeder::class);
    $this->seed(SiteStructureSeeder::class);
    Activity::query()->delete();
});

describe('HtmlSource', function () {
    it('reads Turkish text and attributes that sit directly next to each other', function () {
        $path = LegacySite::make(['kurum.html' => kurumHtml()]).'/kurum.html';
        $html = HtmlSource::fromFile($path);

        expect($html)->not->toBeNull();

        $cards = $html->all('card');

        expect($cards)->toHaveCount(2)
            ->and($html->text($html->first($cards[1], 'card-subtitle')))->toBe('Yeme & İçme')
            ->and($html->text($html->first($cards[0], 'card-details')))->toBe('İstanbul genelinde geçerlidir. Tüm muayenelerde %25 indirim.')
            ->and($html->attr($html->tag($cards[0], 'img'), 'src'))->toBe('image/Anlasmali-Kurumlar/medipol.webp');
    });

    it('returns null for a missing or empty file and null for an absent element', function () {
        $root = LegacySite::make(['empty.html' => '', 'a.html' => '<html><body><p>x</p></body></html>']);
        $html = HtmlSource::fromFile($root.'/a.html');

        expect(HtmlSource::fromFile($root.'/yok.html'))->toBeNull()
            ->and(HtmlSource::fromFile($root.'/empty.html'))->toBeNull()
            ->and($html->all('card'))->toBe([])
            ->and($html->first(null, 'card'))->toBeNull();
    });

    it('matches whole class tokens only', function () {
        $root = LegacySite::make(['a.html' => '<html><body><div class="project-card">a</div><div class="card extra">b</div></body></html>']);
        $html = HtmlSource::fromFile($root.'/a.html');

        expect($html->all('card'))->toHaveCount(1)
            ->and($html->text($html->all('card')[0]))->toBe('b');
    });

    it('returns the inner html of an element', function () {
        $root = LegacySite::make(['a.html' => '<html><body><div class="x"><p>Merhaba <b>dünya</b></p></div></body></html>']);
        $html = HtmlSource::fromFile($root.'/a.html');

        expect($html->innerHtml($html->all('x')[0]))->toBe('<p>Merhaba <b>dünya</b></p>');
    });
});

describe('partner institutions', function () {
    it('imports each card with benefit, category, logo and order', function () {
        $ctx = runStatic(staticSite());

        $partners = PartnerInstitution::query()->orderBy('sort_order')->get();

        expect($partners)->toHaveCount(2)
            ->and($partners[0]->name)->toBe('Medipol Hastaneleri')
            ->and($partners[0]->category)->toBe('Sağlık Hizmetleri')
            ->and($partners[0]->benefit)->toBe('%25 İndirim. İstanbul genelinde geçerlidir. Tüm muayenelerde %25 indirim.')
            ->and($partners[0]->logo_alt)->toBe('Medipol Hastaneleri')
            ->and($partners[0]->url)->toBeNull()
            ->and($partners[0]->valid_until)->toBeNull()
            ->and($partners[0]->sort_order)->toBeLessThan($partners[1]->sort_order)
            ->and($partners[0]->getFirstMedia('logo'))->not->toBeNull()
            ->and($partners[0]->getFirstMedia('logo')->getCustomProperty('legacy_path'))->toBe('image/Anlasmali-Kurumlar/medipol.webp')
            ->and($partners[1]->category)->toBe('Yeme & İçme')
            ->and($ctx->report->wasImported('html', 'kurum.html#1'))->toBeTrue()
            ->and($ctx->report->wasImported('html', 'kurum.html#2'))->toBeTrue();

        expect(LegacyMap::lookup('html', 'kurum.html#2', PartnerInstitution::class)->exists())->toBeTrue();

        // The second logo file is not in the source tree: the partner still comes, the finding is listed.
        expect($partners[1]->getFirstMedia('logo'))->toBeNull()
            ->and(collect($ctx->report->missingImages())->pluck('reason', 'owner')->all())->toMatchArray(['Melita Cafe' => 'eksik dosya']);
    });

    it('keeps a benefit without a badge or without details', function () {
        $card = '<div class="card"><div class="card-title">Yalnız Rozet</div><span class="discount-badge">%10 İndirim</span></div>'
            .'<div class="card"><div class="card-title">Yalnız Metin</div><div class="card-details">Sadece açıklama.</div></div>'
            .'<div class="card"><div class="card-title">Hiçbiri</div></div>';

        runStatic(staticSite(['kurum.html' => kurumHtml($card)]));

        expect(PartnerInstitution::query()->where('name', 'Yalnız Rozet')->value('benefit'))->toBe('%10 İndirim')
            ->and(PartnerInstitution::query()->where('name', 'Yalnız Metin')->value('benefit'))->toBe('Sadece açıklama.')
            ->and(PartnerInstitution::query()->where('name', 'Hiçbiri')->value('benefit'))->toBeNull();
    });

    it('skips a card without a title', function () {
        $ctx = runStatic(staticSite(['kurum.html' => kurumHtml('<div class="card"><div class="card-subtitle">Başlıksız</div></div>')]));

        expect(PartnerInstitution::query()->count())->toBe(2)
            ->and($ctx->report->table('html')->skippedRows())->toHaveKey('kurum.html#3');
    });
});

describe('projects', function () {
    it('imports every card as a draft without images and flags it for review', function () {
        $ctx = runStatic(staticSite());

        $projects = Project::query()->orderBy('sort_order')->get();

        expect($projects)->toHaveCount(2)
            ->and($projects[0]->name)->toBe('EduSupport – Burs Köprüsü')
            ->and($projects[0]->summary)->toBe('Geleceğe yatırım, öğrenciye destek.')
            ->and($projects[1]->summary)->toBe('Köklü bağlar.')
            ->and($projects[0]->body)->toBe('<p>MÜMDER olarak öğrencilerimizin eğitim yolculuğunu destekliyoruz.</p>')
            ->and($projects[0]->progress)->toBe(ProjectStatus::Running)
            ->and($projects[0]->status)->toBe(PublishStatus::Draft)
            ->and($projects[0]->published_at)->toBeNull()
            ->and($projects[0]->trashed())->toBeFalse()
            ->and($projects[0]->getMedia('cover'))->toHaveCount(0)
            ->and(Project::query()->published()->count())->toBe(0)
            ->and(Project::onlyTrashed()->count())->toBe(0);

        $flags = collect($ctx->report->flags());

        expect($flags->where('owner', 'EduSupport – Burs Köprüsü')->pluck('message')->all())->toContain(REVIEW_FLAG)
            ->and($flags->where('owner', 'Mezun Buluşmaları')->pluck('message')->all())->toContain(REVIEW_FLAG)
            ->and($flags->firstWhere('message', REVIEW_FLAG)['revision'])->toBe('3. Bölüm · İç sayfalar 4');
    });

    it('splits a project description at blank lines into paragraphs', function () {
        $html = str_replace('Mezunlar bir araya geliyor.', "Birinci paragraf.\n\nİkinci paragraf.", projelerHtml());

        runStatic(staticSite([...fullSite(), 'Projeler.html' => $html]));

        expect(Project::query()->where('name', 'Mezun Buluşmaları')->value('body'))->toBe('<p>Birinci paragraf.</p><p>İkinci paragraf.</p>');
    });

    it('lists what it left out of each project in the report', function () {
        $ctx = runStatic(staticSite());
        $messages = collect($ctx->report->flags())->where('owner', 'EduSupport – Burs Köprüsü')->pluck('message')->implode(' | ');

        expect($messages)->toContain('Eğitim & Burs')
            ->and($messages)->toContain('Burs Desteği')
            ->and($messages)->toContain('Destek Ol')
            ->and($messages)->toContain('görsel');

        $lines = implode("\n", $ctx->report->notes()['Aktarılmayan statik içerik'] ?? []);

        expect($lines)->toContain('taahhüt');
    });

    it('does not create a second project on a re-run and leaves panel edits alone', function () {
        $source = staticSite();
        runStatic($source);

        $project = Project::query()->orderBy('sort_order')->firstOrFail();
        $project->update(['name' => 'Panelde değişti', 'status' => PublishStatus::Published, 'published_at' => now()->subDay()]);

        $second = runStatic($source);

        expect(Project::query()->count())->toBe(2)
            ->and($project->fresh()->name)->toBe('Panelde değişti')
            ->and($second->report->table('html')->importedCount())->toBe(0)
            ->and($second->report->table('html')->alreadyImportedCount())->toBeGreaterThanOrEqual(2);
    });

    it('does not bring back a project that was trashed or deleted permanently', function () {
        $source = staticSite();
        runStatic($source);

        $first = Project::query()->orderBy('sort_order')->firstOrFail();
        $second = Project::query()->orderByDesc('sort_order')->firstOrFail();
        $first->delete();
        $second->forceDelete();

        $ctx = runStatic($source);

        expect(Project::query()->count())->toBe(0)
            ->and(Project::onlyTrashed()->count())->toBe(1)
            ->and($ctx->report->table('html')->skippedRows())->toHaveKey('Projeler.html#2')
            ->and($ctx->report->table('html')->skippedRows()['Projeler.html#2'])->toBe('panelden silinmiş, yeniden oluşturulmadı');
    });
});

describe('page texts', function () {
    it('fills a page whose body is the seeder placeholder and marks it as awaiting new text', function () {
        expect(Page::query()->where('slug', 'tarihcemiz')->value('body'))->toBe(SiteStructureSeeder::PLACEHOLDER);

        $ctx = runStatic(staticSite());
        $page = Page::query()->where('slug', 'tarihcemiz')->firstOrFail();

        expect($page->body)->toContain('<p>MÜMDER 1994 yılında resmî kimliğine kavuşmuştur.</p>')
            ->and($page->body)->toContain('<p>2003 yılında Aksaray&#039;da merkez açılmıştır.</p>')
            ->and($page->body)->not->toContain('Orbitron')
            ->and($page->body)->not->toContain('particle')
            ->and($page->body)->not->toContain('font-family')
            ->and($page->body)->not->toContain('<h1')
            ->and($page->body)->not->toContain('Geri')
            ->and($ctx->report->wasImported('html', 'tarihcemiz.html'))->toBeTrue()
            ->and(LegacyMap::lookup('html', 'tarihcemiz.html', Page::class)->exists())->toBeTrue()
            ->and(collect($ctx->report->flags())->where('owner', 'tarihcemiz')->pluck('message')->all())->toContain(NEW_TEXT_FLAG);
    });

    it('turns every value card into a heading and a paragraph', function () {
        runStatic(staticSite());
        $body = Page::query()->where('slug', 'degerlerimiz')->value('body');

        expect(substr_count($body, '<h3>'))->toBe(5)
            ->and($body)->toContain('<h3>Eğitime Destek</h3><p>Metin 1.</p>')
            ->and($body)->toContain('<h3>Medeniyetimize Bağlılık</h3><p>Metin 5.</p>')
            ->and($body)->not->toContain('fa-landmark')
            ->and($body)->not->toContain('color:red');
    });

    it('does not touch a page that was edited and says so', function () {
        Page::query()->where('slug', 'degerlerimiz')->update(['body' => '<p>Elle yazılmış metin.</p>']);

        $ctx = runStatic(staticSite());

        expect(Page::query()->where('slug', 'degerlerimiz')->value('body'))->toBe('<p>Elle yazılmış metin.</p>')
            ->and($ctx->report->table('html')->skippedRows()['degerlerimiz.html'])->toBe('sayfa düzenlenmiş, dokunulmadı')
            ->and($ctx->report->wasImported('html', 'degerlerimiz.html'))->toBeFalse()
            ->and(LegacyMap::lookup('html', 'degerlerimiz.html', Page::class)->isNew())->toBeTrue();
    });

    it('also fills a page with an empty body', function () {
        Page::query()->where('slug', 'degerlerimiz')->update(['body' => null]);

        runStatic(staticSite());

        expect(Page::query()->where('slug', 'degerlerimiz')->value('body'))->toContain('<h3>Eğitime Destek</h3>');
    });

    it('keeps the president message text and raises the review flags', function () {
        $ctx = runStatic(staticSite());
        $body = (string) Page::query()->where('slug', 'baskandan-mesaj')->value('body');
        $flags = collect($ctx->report->flags())->where('owner', 'baskandan-mesaj');
        $messages = $flags->pluck('message')->implode(' | ');

        expect($body)->toContain('<p>Marmara Üniversitesi Mezun ve Mensupları Derneği, köklü bir geçmişin izinden yürümektedir.</p>')
            ->and($body)->toContain('<p>2018 yılında kamu yararı statüsü kazanmış')
            ->and($body)->toContain('<p>Örnek Başkan</p>')
            ->and($body)->not->toContain('color:red')
            ->and($body)->not->toContain('baskan.webp')
            ->and($messages)->toContain(NEW_TEXT_FLAG)
            ->and($messages)->toContain('Kamu yararı yılı 2018 → 2019 kontrol edilmeli')
            ->and($messages)->toContain('çift isim, fazla tırnak')
            ->and($messages)->toContain('fotoğraf')
            ->and($flags->firstWhere('message', 'Kamu yararı yılı 2018 → 2019 kontrol edilmeli')['revision'])->toBe('2. Bölüm · İçerik 6');
    });

    it('does not raise the public benefit flag when 2018 is not in the text', function () {
        $ctx = runStatic(staticSite([...fullSite(), 'baskanmesaj.html' => baskanHtml('2019')]));

        expect(collect($ctx->report->flags())->pluck('message')->implode(' | '))->not->toContain('2018 → 2019')
            ->and(collect($ctx->report->flags())->pluck('message')->implode(' | '))->toContain(NEW_TEXT_FLAG);
    });

    it('marks the two pages awaiting new text even when the body was already edited', function () {
        Page::query()->whereIn('slug', ['tarihcemiz', 'baskandan-mesaj'])->update(['body' => '<p>Elle yazıldı.</p>']);

        $ctx = runStatic(staticSite());
        $owners = collect($ctx->report->flags())->where('message', NEW_TEXT_FLAG)->pluck('owner')->sort()->values()->all();

        expect($owners)->toBe(['baskandan-mesaj', 'tarihcemiz']);
    });

    it('skips a page that does not exist and never creates one', function () {
        Page::query()->where('slug', 'tarihcemiz')->forceDelete();
        $before = Page::withTrashed()->count();

        $ctx = runStatic(staticSite());

        expect(Page::withTrashed()->count())->toBe($before)
            ->and(Page::withTrashed()->where('slug', 'tarihcemiz')->exists())->toBeFalse()
            ->and($ctx->report->table('html')->skippedRows()['tarihcemiz.html'])->toBe('sayfa bulunamadı');
    });

    it('does not fill a trashed page', function () {
        Page::query()->where('slug', 'tarihcemiz')->firstOrFail()->delete();

        $ctx = runStatic(staticSite());

        expect(Page::withTrashed()->where('slug', 'tarihcemiz')->value('body'))->toBe(SiteStructureSeeder::PLACEHOLDER)
            ->and($ctx->report->table('html')->skippedRows())->toHaveKey('tarihcemiz.html');
    });

    it('does not write the page body again on a re-run', function () {
        $source = staticSite();
        runStatic($source);

        Page::query()->where('slug', 'tarihcemiz')->update(['body' => SiteStructureSeeder::PLACEHOLDER]);

        $second = runStatic($source);

        // The ledger holds the page, so even a body that looks untouched again is left as it is.
        expect(Page::query()->where('slug', 'tarihcemiz')->value('body'))->toBe(SiteStructureSeeder::PLACEHOLDER)
            ->and($second->report->table('html')->alreadyImportedCount())->toBeGreaterThanOrEqual(3)
            ->and($second->report->wasImported('html', 'tarihcemiz.html'))->toBeFalse();
    });
});

describe('missing sources', function () {
    it('skips every missing file with "kaynak bulunamadı" and does not stop', function () {
        $ctx = runStatic(LegacySite::make(['kurum.html' => kurumHtml()]));
        $skipped = $ctx->report->table('html')->skippedRows();

        expect($skipped)->toMatchArray([
            'Projeler.html' => 'kaynak bulunamadı',
            'tarihcemiz.html' => 'kaynak bulunamadı',
            'degerlerimiz.html' => 'kaynak bulunamadı',
            'baskanmesaj.html' => 'kaynak bulunamadı',
        ])
            ->and(PartnerInstitution::query()->count())->toBe(2)
            ->and($ctx->report->table('html')->failedCount())->toBe(0);
    });

    it('skips a file whose selector is not found', function () {
        $ctx = runStatic(LegacySite::make([
            'kurum.html' => '<html><body><p>boş</p></body></html>',
            'degerlerimiz.html' => '<html><body><p>boş</p></body></html>',
            'tarihcemiz.html' => '<html><body><p>boş</p></body></html>',
        ]));

        expect($ctx->report->table('html')->skippedRows()['kurum.html'])->toBe('kaynak bulunamadı')
            ->and($ctx->report->table('html')->skippedRows()['degerlerimiz.html'])->toBe('kaynak bulunamadı')
            ->and($ctx->report->table('html')->skippedRows()['tarihcemiz.html'])->toBe('kaynak bulunamadı')
            ->and(Page::query()->where('slug', 'tarihcemiz')->value('body'))->toBe(SiteStructureSeeder::PLACEHOLDER);
    });

    it('lists the pages it does not import with the reason', function () {
        $ctx = runStatic(LegacySite::make());
        $lines = implode("\n", $ctx->report->notes()['Eşlenmeyen kaynak'] ?? []);

        expect($lines)->toContain('index.html')
            ->and($lines)->toContain('burs.html')
            ->and($lines)->toContain('iletisim.html')
            ->and($lines)->toContain('kurumsal-kimlik.html')
            ->and($lines)->toContain('mediacenter.html')
            ->and($lines)->toContain('yonetim-kurulu.html')
            ->and($lines)->toContain('navbar.html');
    });
});

describe('re-run', function () {
    it('changes no counts on the second run', function () {
        $source = staticSite();
        runStatic($source);

        $counts = [PartnerInstitution::query()->count(), Project::query()->count(), Page::query()->count()];
        $second = runStatic($source);

        expect([PartnerInstitution::query()->count(), Project::query()->count(), Page::query()->count()])->toBe($counts)
            ->and($second->report->table('html')->importedCount())->toBe(0)
            ->and($second->report->table('html')->alreadyImportedCount())->toBe(7)
            ->and($second->report->table('html')->skippedCount())->toBe(0)
            ->and(Media_count())->toBe(1);
    });

    it('lists a changed source row but does not update it', function () {
        $source = staticSite();
        runStatic($source);

        file_put_contents($source.'/kurum.html', str_replace('Sağlık Hizmetleri', 'Sağlık', kurumHtml()));
        $second = runStatic($source);

        expect($second->report->table('html')->changedKeys())->toBe(['kurum.html#1'])
            ->and(PartnerInstitution::query()->where('name', 'Medipol Hastaneleri')->value('category'))->toBe('Sağlık Hizmetleri');
    });

    it('does not bring back a partner that was deleted permanently', function () {
        $source = staticSite();
        runStatic($source);

        PartnerInstitution::query()->where('name', 'Melita Cafe')->firstOrFail()->forceDelete();
        $ctx = runStatic($source);

        expect(PartnerInstitution::query()->count())->toBe(1)
            ->and($ctx->report->table('html')->skippedRows()['kurum.html#2'])->toBe('panelden silinmiş, yeniden oluşturulmadı');
    });
});

function Media_count(): int
{
    return Media::query()->count();
}

describe('dry run', function () {
    it('writes nothing and reports the same counts and missing images as a real run', function () {
        bindStaticPipeline();
        $source = staticSite();

        $writes = [];
        DB::listen(function ($query) use (&$writes): void {
            if (preg_match('/^\s*(insert|update|delete|replace)\b/i', $query->sql) === 1) {
                $writes[] = $query->sql;
            }
        });

        $this->artisan('mumder:import', ['--dry-run' => true, '--source' => $source])->assertExitCode(0);

        expect($writes)->toBe([])
            ->and(PartnerInstitution::query()->count())->toBe(0)
            ->and(Project::query()->count())->toBe(0)
            ->and(Page::query()->where('slug', 'tarihcemiz')->value('body'))->toBe(SiteStructureSeeder::PLACEHOLDER)
            ->and(Storage::disk('public')->allFiles())->toBe([])
            ->and(Media_count())->toBe(0);

        $this->artisan('mumder:import', ['--source' => $source])->assertExitCode(0);

        expect(PartnerInstitution::query()->count())->toBe(2)
            ->and(Project::query()->count())->toBe(2);

        $disk = Storage::disk('local');
        $files = collect($disk->allFiles('import-reports'));
        $dry = (string) $disk->get((string) $files->first(fn (string $f): bool => str_ends_with($f, '-dry-run.md')));
        $real = (string) $disk->get((string) $files->first(fn (string $f): bool => ! str_ends_with($f, '-dry-run.md')));

        $section = fn (string $md, string $heading): string => preg_match('/^## '.preg_quote($heading, '/').'\n(.*?)(?=\n## |\z)/ms', $md, $m) === 1 ? $m[1] : '';
        $row = fn (string $md): string => preg_match('/^\| html \|.*$/m', $md, $m) === 1 ? $m[0] : '';

        expect($section($dry, 'Eksik görseller'))->not->toBe('')
            ->and($section($dry, 'Eksik görseller'))->toBe($section($real, 'Eksik görseller'))
            ->and($section($real, 'Eksik görseller'))->toContain('Melita Cafe')
            ->and($row($dry))->toBe('| html | 7 | 7 | 0 | 0 | 0 |')
            ->and($row($real))->toBe($row($dry))
            ->and($section($dry, 'İşaretler'))->toBe($section($real, 'İşaretler'))
            ->and($dry)->toContain('Aktarılacak')
            ->and($real)->not->toContain('Aktarılacak');
    });

    it('counts a re-run the same in both modes', function () {
        $source = staticSite();
        runStatic($source);

        $dry = runStatic($source, dryRun: true);
        $real = runStatic($source);

        expect($dry->report->table('html')->counts())->toBe($real->report->table('html')->counts());
    });
});
