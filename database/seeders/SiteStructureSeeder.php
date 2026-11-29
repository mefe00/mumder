<?php

namespace Database\Seeders;

use App\Enums\ButtonStyle;
use App\Enums\MenuLocation;
use App\Enums\PageTemplate;
use App\Models\Board;
use App\Models\MenuItem;
use App\Models\Page;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Creates the fixed pages (as drafts with a placeholder body) and the header and footer menus
 * (SPEC §4, revision list section 1). Safe to run repeatedly and never overwrites panel edits:
 * an existing page (trashed ones too) is left alone, and a menu that already has entries is not rebuilt (only a missing description of a top level entry is filled).
 *
 * Run it after BoardsSeeder: the board pages look their board up by slug (no board: the option stays empty).
 * Slugs and sort orders are set here, because seeding may run with model events disabled.
 */
class SiteStructureSeeder extends Seeder
{
    public const PLACEHOLDER = '<p>İçerik hazırlanıyor.</p>';

    public const ABOUT_DESCRIPTION = 'Derneğimizin tarihçesi, değerleri, kurulları ve temsilcilikleri.';

    /**
     * Pages as [title, parent slug, template, options, slug]. The slug is made from the title when left out.
     * Options: a board slug for "board", otherwise the template_options as they are stored.
     * Order matters: parents first; it is also the sort order.
     *
     * @var list<array{0: string, 1: string|null, 2: PageTemplate, 3?: array<string, string>, 4?: string}>
     */
    private const PAGES = [
        ['Hakkımızda', null, PageTemplate::Default, [], 'hakkimizda'],
        ['Tarihçemiz', 'hakkimizda', PageTemplate::Default],
        ['Değerlerimiz', 'hakkimizda', PageTemplate::Default],
        ['Kamu Yararı Statüsü', 'hakkimizda', PageTemplate::Default],
        ['Marmara Üniversitesi ve MÜMDER', 'hakkimizda', PageTemplate::Board, ['board' => 'rektorlerimiz']],
        ['Başkan\'dan Mesaj', 'hakkimizda', PageTemplate::Default],
        ['Yönetim Kurulu', 'hakkimizda', PageTemplate::Board, ['board' => 'yonetim-kurulu']],
        ['Denetim Kurulu', 'hakkimizda', PageTemplate::Board, ['board' => 'denetim-kurulu']],
        ['İstişare Kurulu', 'hakkimizda', PageTemplate::Board, ['board' => 'istisare-kurulu']],
        ['Komisyonlar', 'hakkimizda', PageTemplate::Default],
        ['Kurucularımız ve Önceki Dönem Başkanlarımız', 'hakkimizda', PageTemplate::Founders],
        ['İl Temsilcilikleri', 'hakkimizda', PageTemplate::Representatives, ['scope' => 'il']],
        ['Ülke Temsilcilikleri', 'hakkimizda', PageTemplate::Representatives, ['scope' => 'ulke']],
        ['Tüzük ve Raporlar', 'hakkimizda', PageTemplate::Documents],
        ['Burs', null, PageTemplate::Default, [], 'burs'],
        ['Burs Programı', 'burs', PageTemplate::Default],
        ['Burs Başvurusu', 'burs', PageTemplate::Form, ['form_type' => 'burs']],
        ['Burs Ver', 'burs', PageTemplate::Form, ['form_type' => 'bagis']],
        ['Sıkça Sorulan Sorular', 'burs', PageTemplate::Faq, ['category' => 'burs']],
        ['İletişim', null, PageTemplate::Contact, [], 'iletisim'],
        ['Üye Ol', null, PageTemplate::Form, ['form_type' => 'uyelik'], 'uye-ol'],
        ['Destek Ol', null, PageTemplate::Form, ['form_type' => 'bagis'], 'destek-ol'],
        ['KVKK', null, PageTemplate::Default, [], 'kvkk'],
        ['Çerez Politikası', null, PageTemplate::Default, [], 'cerez-politikasi'],
        ['Logo ve Basın Kiti', null, PageTemplate::Documents, ['category' => 'basin_kiti'], 'logo-ve-basin-kiti'],
    ];

    /**
     * Header menu as [label, target, children, button style, description]. A target starting with "/" is a link,
     * anything else is a page slug. Groups without a page of their own use the target of their first child.
     *
     * @var list<array<int, mixed>>
     */
    private const HEADER = [
        ['Hakkımızda', 'hakkimizda', [
            ['Biz Kimiz', 'tarihcemiz', [
                ['Tarihçemiz', 'tarihcemiz'],
                ['Değerlerimiz', 'degerlerimiz'],
                ['Kamu Yararı Statüsü', 'kamu-yarari-statusu'],
                ['Marmara Üniversitesi ve MÜMDER', 'marmara-universitesi-ve-mumder'],
            ]],
            ['Başkan\'dan Mesaj', 'baskandan-mesaj'],
            ['Yönetim', 'yonetim-kurulu', [
                ['Yönetim Kurulu', 'yonetim-kurulu'],
                ['Denetim Kurulu', 'denetim-kurulu'],
                ['İstişare Kurulu', 'istisare-kurulu'],
                ['Komisyonlar', 'komisyonlar'],
            ]],
            ['Kurucularımız ve Önceki Dönem Başkanlarımız', 'kurucularimiz-ve-onceki-donem-baskanlarimiz'],
            ['Temsilciliklerimiz', 'il-temsilcilikleri', [
                ['İl Temsilcilikleri', 'il-temsilcilikleri'],
                ['Ülke Temsilcilikleri', 'ulke-temsilcilikleri'],
            ]],
            ['Tüzük ve Raporlar', 'tuzuk-ve-raporlar'],
        ], null, self::ABOUT_DESCRIPTION],
        ['Burs', 'burs', [
            ['Burs Programı', 'burs-programi'],
            ['Burs Başvurusu', 'burs-basvurusu'],
            ['Burs Ver', 'burs-ver'],
            ['Sıkça Sorulan Sorular', 'sikca-sorulan-sorular'],
        ]],
        ['Faaliyetler', '/faaliyetler/projeler', [
            ['Projeler', '/faaliyetler/projeler'],
            ['Etkinlikler', '/faaliyetler/etkinlikler'],
        ]],
        ['Mezunlar', '/mezunlar/degerli-mezunlarimiz', [
            ['Değerli Mezunlarımız', '/mezunlar/degerli-mezunlarimiz'],
            ['Mezun Hikâyeleri', '/mezunlar/mezun-hikayeleri'],
            ['Anlaşmalı Kurumlar', '/mezunlar/anlasmali-kurumlar'],
        ]],
        ['Medya', '/medya/haberler', [
            ['Haberler', '/medya/haberler'],
            ['Galeri', '/medya/galeri'],
            ['Bülten', '/medya/bulten'],
        ]],
        ['İletişim', 'iletisim'],
        ['Üye Ol', 'uye-ol', [], ButtonStyle::Outline],
        ['Destek Ol', '/destek-ol', [], ButtonStyle::Solid],
    ];

    /**
     * Footer menu, two levels at most: the About column (the first level of the header's About menu, same order
     * and pages; built from HEADER in footer()), then flat entries.
     *
     * @var list<array<int, mixed>>
     */
    private const FOOTER_FLAT = [
        ['Logo ve Basın Kiti', 'logo-ve-basin-kiti'],
        ['KVKK', 'kvkk'],
        ['Çerez Politikası', 'cerez-politikasi'],
    ];

    public function run(): void
    {
        $this->seedPages();
        $this->seedMenu(MenuLocation::Header, self::HEADER);
        $this->seedMenu(MenuLocation::Footer, $this->footer());
    }

    /**
     * @return list<array<int, mixed>>
     */
    private function footer(): array
    {
        $about = self::HEADER[0];
        $children = array_map(fn (array $child): array => [$child[0], $child[1]], $about[2]);

        return [[$about[0], $about[1], $children], ...self::FOOTER_FLAT];
    }

    private function seedPages(): void
    {
        $order = 1;

        foreach (self::PAGES as $definition) {
            [$title, $parentSlug, $template] = $definition;
            $slug = $definition[4] ?? Str::slug($title, '-', 'tr');

            // Existing pages keep whatever was edited in the panel; trashed ones stay trashed.
            Page::withTrashed()->firstOrCreate(
                ['slug' => $slug],
                [
                    'parent_id' => $parentSlug === null ? null : $this->pageId($parentSlug),
                    'title' => $title,
                    'body' => self::PLACEHOLDER,
                    'template' => $template,
                    'template_options' => $this->templateOptions($definition[3] ?? []),
                    'sort_order' => $order,
                ],
            );

            $order++;
        }
    }

    /**
     * @param  array<string, string>  $options
     * @return array<string, int|string>|null
     */
    private function templateOptions(array $options): ?array
    {
        if (isset($options['board'])) {
            $boardId = Board::query()->where('slug', $options['board'])->value('id');

            return $boardId === null ? null : ['board_id' => $boardId];
        }

        return $options === [] ? null : $options;
    }

    /**
     * Builds one menu, unless it already has entries (they may have been edited in the panel).
     *
     * @param  list<array<int, mixed>>  $items
     */
    private function seedMenu(MenuLocation $location, array $items): void
    {
        if (MenuItem::query()->where('location', $location)->exists()) {
            $this->fillDescriptions($location, $items);

            return;
        }

        $this->seedItems($location, $items, null);
    }

    /**
     * An existing menu keeps everything, only a missing description of a top level entry is filled in.
     *
     * @param  list<array<int, mixed>>  $items
     */
    private function fillDescriptions(MenuLocation $location, array $items): void
    {
        foreach ($items as $item) {
            if (isset($item[4])) {
                MenuItem::query()
                    ->where('location', $location)
                    ->whereNull('parent_id')
                    ->where('label', $item[0])
                    ->whereNull('description')
                    ->toBase() // keeps updated_at as it is
                    ->update(['description' => $item[4]]);
            }
        }
    }

    /**
     * @param  list<array<int, mixed>>  $items
     */
    private function seedItems(MenuLocation $location, array $items, ?int $parentId): void
    {
        foreach ($items as $index => $item) {
            [$label, $target] = $item;
            $style = $item[3] ?? null;

            $entry = MenuItem::query()->create([
                'location' => $location,
                'parent_id' => $parentId,
                'label' => $label,
                'description' => $item[4] ?? null,
                'page_id' => str_starts_with($target, '/') ? null : $this->pageId($target),
                'url' => str_starts_with($target, '/') ? $target : null,
                'sort_order' => $index + 1,
                'is_button' => $style !== null,
                'button_style' => $style,
            ]);

            $this->seedItems($location, $item[2] ?? [], $entry->id);
        }
    }

    private function pageId(string $slug): int
    {
        return Page::withTrashed()->where('slug', $slug)->value('id')
            ?? throw new RuntimeException("Page [{$slug}] is missing.");
    }
}
