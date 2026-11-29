<?php

namespace App\Import\Legacy\Steps;

use App\Enums\ProjectStatus;
use App\Enums\PublishStatus;
use App\Import\Legacy\HtmlSource;
use App\Import\Legacy\ImportContext;
use App\Import\Legacy\LegacyHtml;
use App\Import\Legacy\LegacyMap;
use App\Import\Legacy\TableReport;
use App\Models\Page;
use App\Models\PartnerInstitution;
use App\Models\Project;
use Closure;
use Database\Seeders\SiteStructureSeeder;
use DOMElement;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * Content that only exists in the old site's static .html files: partner institutions (kurum.html),
 * projects as drafts (Projeler.html) and the bodies of three pages that already exist.
 * Every source is optional: a missing file or selector is reported and the step moves on.
 * Ledger keys: ('html', '<file>[#n]').
 */
class StaticHtmlStep implements Step
{
    private const TABLE = 'html';

    private const MISSING_SOURCE = 'kaynak bulunamadı';

    private const GONE = 'panelden silinmiş, yeniden oluşturulmadı';

    private const REVIEW_PROJECT = 'İngilizce ad; Türkçe ad ve güncel durum ★ müşteriden. Girilince yayımlayın';

    private const NEW_TEXT = 'Yeni metin bekleniyor (revizyon listesi)';

    private const NOTES_UNMAPPED = 'Eşlenmeyen kaynak';

    private const NOTES_LEFT_OUT = 'Aktarılmayan statik içerik';

    /** Static pages that are not imported at all, with the reason. */
    private const NOT_IMPORTED = [
        'index.html' => 'sayılar, "Neler Sunuyoruz" ve başkan alıntısı ★ müşteriden ya da revize edilecek (1. Bölüm · Ana sayfa 2, 4, 6)',
        'burs.html' => 'burs süreci metinleri ★ müşteriden (3. Bölüm · İç sayfalar 1); taahhüt formu F5/F6\'da',
        'iletisim.html' => 'iletişim bilgileri panel ayarlarına ★ müşteriden (tam adres) girilir',
        'kurumsal-kimlik.html' => '"Logo ve Basın Kiti" belgeleri ★ müşteriden',
        'mediacenter.html' => 'veritabanından beslenir (icerikler)',
        'yonetim-kurulu.html' => 'veritabanından beslenir (uyeler, uyelik_gorev)',
        'denetim-kurulu.html' => 'veritabanından beslenir (uyeler, uyelik_gorev)',
        'istisare.html' => 'veritabanından beslenir (uyeler, uyelik_gorev)',
        'kurucu-uyeler.html' => 'veritabanından beslenir (uyeler, uyelik_gorev)',
        'eski-baskanlar.html' => 'veritabanından beslenir (uyeler, uyelik_gorev)',
        'il-temsilciligi.html' => 'veritabanından beslenir (uyeler, uyelik_gorev)',
        'country.html' => 'veritabanından beslenir (uyeler, uyelik_gorev)',
        'rektorlerimiz.html' => 'veritabanından beslenir (uyeler, uyelik_gorev)',
        'eski-mezunlarimiz.html' => 'veritabanından beslenir (uyeler, uyelik_gorev)',
        'navbar.html' => 'menü F2 seeder\'ında kuruldu',
        'footer.html' => 'menü F2 seeder\'ında kuruldu',
    ];

    private const QUOTES = "\"'“”„‟‘’‚«»‹›";

    public function name(): string
    {
        return 'Statik sayfalar';
    }

    public function run(ImportContext $ctx): void
    {
        foreach (self::NOT_IMPORTED as $file => $reason) {
            $ctx->report->note(self::NOTES_UNMAPPED, "{$file}: {$reason}");
        }

        $table = $ctx->report->table(self::TABLE);

        $this->partners($ctx, $table);
        $this->projects($ctx, $table);
        $this->tarihce($ctx, $table);
        $this->values($ctx, $table);
        $this->presidentMessage($ctx, $table);
    }

    private function open(ImportContext $ctx, TableReport $table, string $file): ?HtmlSource
    {
        $path = $ctx->sourcePath($file);
        $html = $path === null ? null : HtmlSource::fromFile($path);

        if (! $html instanceof HtmlSource) {
            $this->sourceMissing($table, $file);
        }

        return $html;
    }

    private function sourceMissing(TableReport $table, string $file): void
    {
        $table->source(1);
        $table->skipped($file, self::MISSING_SOURCE);
    }

    private function partners(ImportContext $ctx, TableReport $table): void
    {
        $file = 'kurum.html';
        $html = $this->open($ctx, $table, $file);

        if (! $html instanceof HtmlSource) {
            return;
        }

        $cards = $html->all('card');

        if ($cards === []) {
            $this->sourceMissing($table, $file);

            return;
        }

        foreach ($cards as $index => $card) {
            $n = $index + 1;
            $key = "{$file}#{$n}";
            $table->source(1);

            $name = $html->text($html->first($card, 'card-title'));

            if ($name === '') {
                $table->skipped($key, 'başlık yok');

                continue;
            }

            $category = $html->text($html->first($card, 'card-subtitle'));
            $badge = rtrim($html->text($html->first($card, 'discount-badge')), '. ');
            $details = $html->text($html->first($card, 'card-details'));
            $benefit = implode('. ', array_filter([$badge, $details], fn (string $part): bool => $part !== ''));
            $src = $html->attr($html->tag($card, 'img'), 'src');

            $hash = LegacyMap::hashOf(['name' => $name, 'category' => $category, 'benefit' => $benefit, 'src' => $src]);

            if (! $this->isNew($table, $key, PartnerInstitution::class, $hash)) {
                continue;
            }

            if (mb_strlen($category) > 100) {
                $ctx->report->flag($name, 'kategori 100 karaktere kesildi: '.$category);
            }

            $real = $ctx->checkImage($name, $src);

            $this->create($table, $key, fn () => $ctx->write(function () use ($ctx, $name, $category, $benefit, $n, $real, $src, $key, $hash): void {
                $partner = PartnerInstitution::create([
                    'name' => mb_substr($name, 0, 255),
                    'logo_alt' => mb_substr($name, 0, 160),
                    'category' => $category === '' ? null : mb_substr($category, 0, 100),
                    'benefit' => $benefit === '' ? null : $benefit,
                    'url' => null,
                    'valid_until' => null,
                    'sort_order' => $n,
                ]);

                if ($real !== null) {
                    $ctx->attachChecked($partner, 'logo', $real, (string) $src, $name);
                }

                LegacyMap::record(self::TABLE, $key, $partner, $hash);
            }));
        }
    }

    private function projects(ImportContext $ctx, TableReport $table): void
    {
        $file = 'Projeler.html';
        $html = $this->open($ctx, $table, $file);

        if (! $html instanceof HtmlSource) {
            return;
        }

        $cards = $html->all('project-card');

        if ($cards === []) {
            $this->sourceMissing($table, $file);

            return;
        }

        $ctx->report->note(self::NOTES_LEFT_OUT, 'Projeler.html: proje görselleri aktarılmadı (stok görsel, istockphoto lisansı); projeler görselsiz, taslak olarak geldi');
        $ctx->report->note(self::NOTES_LEFT_OUT, 'Projeler.html: etiket, meta ve "Destek Ol" düğmesi aktarılmadı; her projenin işaretinde listelendi');

        if ($html->hasId('pledge-section')) {
            $ctx->report->note(self::NOTES_LEFT_OUT, 'Projeler.html: taahhüt bölümü (#pledge-section) aktarılmadı; taahhüt formu F5/F6\'da');
        }

        foreach ($cards as $index => $card) {
            $n = $index + 1;
            $key = "{$file}#{$n}";
            $table->source(1);

            $name = $html->text($html->first($card, 'project-title'));

            if ($name === '') {
                $table->skipped($key, 'başlık yok');

                continue;
            }

            $slogan = trim((string) preg_replace('/^[\s'.self::QUOTES.']+|[\s'.self::QUOTES.']+$/u', '', $html->text($html->first($card, 'project-slogan'))));
            $description = $html->first($card, 'project-description');
            $body = $description !== null && $html->text($description) !== ''
                ? LegacyHtml::toRichText($this->paragraphs(trim($html->innerHtml($description))))
                : null;
            $tag = $html->text($html->first($card, 'project-tag'));
            $meta = $html->text($html->first($card, 'project-meta'));
            $button = $html->text($html->first($card, 'support-btn'));

            $hash = LegacyMap::hashOf(['name' => $name, 'slogan' => $slogan, 'body' => $body]);

            if (! $this->isNew($table, $key, Project::class, $hash)) {
                continue;
            }

            $summary = $slogan === '' ? null : $slogan;

            if ($summary !== null && mb_strlen($summary) > 300) {
                $ctx->report->flag($name, 'özet 300 karaktere kesildi: '.$summary);
                $summary = mb_substr($summary, 0, 300);
            }

            if ($body === null) {
                $ctx->report->flag($name, 'proje açıklaması boş');
            }

            $ctx->report->flag($name, self::REVIEW_PROJECT, '3. Bölüm · İç sayfalar 4');
            $ctx->report->flag($name, 'Aktarılmayan alanlar: '.implode('; ', array_filter([
                $tag === '' ? null : "etiket \"{$tag}\"",
                $meta === '' ? null : "meta \"{$meta}\"",
                $button === '' ? null : "düğme \"{$button}\"",
                'görsel (stok, aktarılmadı)',
            ])));

            $this->create($table, $key, fn () => $ctx->write(function () use ($name, $summary, $body, $n, $key, $hash): void {
                $project = Project::create([
                    'name' => mb_substr($name, 0, 255),
                    'summary' => $summary,
                    'body' => $body,
                    'progress' => ProjectStatus::Running,
                    'status' => PublishStatus::Draft,
                    'sort_order' => $n,
                ]);

                LegacyMap::record(self::TABLE, $key, $project, $hash);
            }));
        }
    }

    private function tarihce(ImportContext $ctx, TableReport $table): void
    {
        $file = 'tarihcemiz.html';
        $html = $this->open($ctx, $table, $file);

        if (! $html instanceof HtmlSource) {
            return;
        }

        $container = $html->all('tarihce-container')[0] ?? null;

        if (! $container instanceof DOMElement) {
            $table->source(1);
            $table->skipped($file, self::MISSING_SOURCE);

            return;
        }

        // The container also holds the animated background, the back button and the page title:
        // the text itself sits in .history-text, the whole container is only the fallback.
        $text = $html->first($container, 'history-text') ?? $container;

        $this->fillPage($ctx, $table, $file, 'tarihcemiz', $this->paragraphs($html->innerHtml($text)), function () use ($ctx): void {
            $ctx->report->flag('tarihcemiz', self::NEW_TEXT, '★ SPEC §9');
        });
    }

    private function values(ImportContext $ctx, TableReport $table): void
    {
        $file = 'degerlerimiz.html';
        $html = $this->open($ctx, $table, $file);

        if (! $html instanceof HtmlSource) {
            return;
        }

        $body = '';

        foreach ($html->all('value-card') as $card) {
            $title = $html->text($html->tag($card, 'h3'));
            $text = $html->text($html->tag($card, 'p'));

            if ($title === '' && $text === '') {
                continue;
            }

            $body .= '<h3>'.e($title).'</h3><p>'.e($text).'</p>';
        }

        if ($body === '') {
            $table->source(1);
            $table->skipped($file, self::MISSING_SOURCE);

            return;
        }

        $this->fillPage($ctx, $table, $file, 'degerlerimiz', $body);
    }

    private function presidentMessage(ImportContext $ctx, TableReport $table): void
    {
        $file = 'baskanmesaj.html';
        $html = $this->open($ctx, $table, $file);

        if (! $html instanceof HtmlSource) {
            return;
        }

        $element = $html->all('message-text')[0] ?? null;

        if (! $element instanceof DOMElement) {
            $table->source(1);
            $table->skipped($file, self::MISSING_SOURCE);

            return;
        }

        $text = $html->text($element);

        $this->fillPage($ctx, $table, $file, 'baskandan-mesaj', $this->paragraphs($html->innerHtml($element)), function () use ($ctx, $text): void {
            $report = $ctx->report;
            $report->flag('baskandan-mesaj', self::NEW_TEXT, '★ SPEC §9');

            if (str_contains($text, '2018')) {
                $report->flag('baskandan-mesaj', 'Kamu yararı yılı 2018 → 2019 kontrol edilmeli', '2. Bölüm · İçerik 6');
            }

            $report->flag('baskandan-mesaj', 'Eski sayfada çift isim, fazla tırnak vardı; metin değiştirilmedi', '2. Bölüm · Görsel 2');
            $report->flag('baskandan-mesaj', 'Başkan fotoğrafı aktarılmadı (★ yeni fotoğraf)');
        });
    }

    /**
     * Fills the body of an existing page, once. The page is never created, and a body somebody wrote is never replaced.
     *
     * @param  (Closure(): void)|null  $flags  review flags of the page; raised whenever the source text was found
     */
    private function fillPage(ImportContext $ctx, TableReport $table, string $file, string $slug, string $html, ?Closure $flags = null): void
    {
        $table->source(1);
        if ($flags !== null) {
            $flags();
        }
        $body = LegacyHtml::toRichText($html);

        if ($body === null) {
            $table->skipped($file, self::MISSING_SOURCE);

            return;
        }

        $hash = LegacyMap::hashOf(['slug' => $slug, 'body' => $body]);

        if (! $this->isNew($table, $file, Page::class, $hash)) {
            return;
        }

        $page = Page::withTrashed()->where('slug', $slug)->first();

        if (! $page instanceof Page) {
            $table->skipped($file, 'sayfa bulunamadı');

            return;
        }

        if ($page->trashed()) {
            $table->skipped($file, 'sayfa çöpte, dokunulmadı');

            return;
        }

        $current = trim((string) $page->body);

        if ($current !== '' && $current !== SiteStructureSeeder::PLACEHOLDER) {
            $table->skipped($file, 'sayfa düzenlenmiş, dokunulmadı');

            return;
        }

        $this->create($table, $file, fn () => $ctx->write(function () use ($page, $body, $file, $hash): void {
            $page->update(['body' => $body]);

            LegacyMap::record(self::TABLE, $file, $page, $hash);
        }));
    }

    /**
     * Ledger check. True for a row that has to be created; false (already reported) for one the ledger holds.
     *
     * @param  class-string<Model>  $class
     */
    private function isNew(TableReport $table, string $key, string $class, string $hash): bool
    {
        $lookup = LegacyMap::lookup(self::TABLE, $key, $class);

        if ($lookup->isGone()) {
            $table->skipped($key, self::GONE);

            return false;
        }

        if ($lookup->exists()) {
            $table->alreadyImported($key, $lookup->sourceChanged($hash));

            return false;
        }

        return true;
    }

    /**
     * Runs one row's write; a failure is reported and the next row goes on. The row counts as imported when
     * the write finished, and in a dry run (where write() does nothing) when it would have been.
     *
     * @param  callable(): mixed  $write
     */
    private function create(TableReport $table, string $key, callable $write): void
    {
        try {
            $write();
        } catch (Throwable $e) {
            $table->failed($key, $e->getMessage());

            return;
        }

        $table->imported($key);
    }

    /**
     * The old pages break paragraphs with two <br> or with a blank line inside one <p>. Each paragraph
     * becomes a <p> of its own; the words are not touched.
     */
    private function paragraphs(string $html): string
    {
        $html = trim($html);

        if (preg_match('#<(?:p|div|h[1-6]|ul|ol|table|blockquote)\b#i', $html) !== 1) {
            $html = '<p>'.$html.'</p>';
        }

        return (string) preg_replace_callback('#<p\b[^>]*>(.*?)</p\s*>#is', function (array $m): string {
            $parts = preg_split('#(?:<br\s*/?>\s*){2,}|\R\s*\R#iu', $m[1]) ?: [];

            return implode('', array_map(
                fn (string $part): string => '<p>'.$part.'</p>',
                array_filter(array_map('trim', $parts), fn (string $part): bool => $part !== ''),
            ));
        }, $html);
    }
}
