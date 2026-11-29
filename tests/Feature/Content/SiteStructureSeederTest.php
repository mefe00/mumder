<?php

use App\Enums\ButtonStyle;
use App\Enums\MenuLocation;
use App\Enums\PageTemplate;
use App\Enums\PublishStatus;
use App\Filament\Resources\Pages\Schemas\PageForm;
use App\Models\Board;
use App\Models\MenuItem;
use App\Models\Page;
use Database\Seeders\BoardsSeeder;
use Database\Seeders\SiteStructureSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Indented "label" list of the menu of one location (children indented by two spaces).
 *
 * @return array<int, string>
 */
function menuOutline(MenuLocation $location, ?int $parentId = null, int $depth = 0): array
{
    $lines = [];

    foreach (MenuItem::query()->where('location', $location)->where('parent_id', $parentId)->ordered()->get() as $item) {
        $lines[] = str_repeat('  ', $depth).$item->label;
        array_push($lines, ...menuOutline($location, $item->id, $depth + 1));
    }

    return $lines;
}

beforeEach(function () {
    $this->seed(BoardsSeeder::class);
});

it('seeds the same records when run twice', function () {
    $this->seed(SiteStructureSeeder::class);
    $pages = Page::withTrashed()->count();
    $items = MenuItem::query()->count();

    $this->seed(SiteStructureSeeder::class);

    expect($pages)->toBeGreaterThan(20)
        ->and($items)->toBeGreaterThan(30)
        ->and(Page::withTrashed()->count())->toBe($pages)
        ->and(MenuItem::query()->count())->toBe($items);
});

it('builds the header with six titles and two buttons', function () {
    $this->seed(SiteStructureSeeder::class);

    $top = MenuItem::query()->where('location', MenuLocation::Header)->whereNull('parent_id')->ordered()->get();

    expect($top->where('is_button', false)->pluck('label')->all())
        ->toBe(['Hakkımızda', 'Burs', 'Faaliyetler', 'Mezunlar', 'Medya', 'İletişim'])
        ->and($top->where('is_button', true)->pluck('label')->all())->toBe(['Üye Ol', 'Destek Ol'])
        ->and($top->last()->is_button)->toBeTrue();

    $join = $top->firstWhere('label', 'Üye Ol');
    $donate = $top->firstWhere('label', 'Destek Ol');

    expect($join->button_style)->toBe(ButtonStyle::Outline)
        ->and($join->page->path())->toBe('/uye-ol')
        ->and($donate->button_style)->toBe(ButtonStyle::Solid)
        ->and($donate->url)->toBe('/destek-ol')
        ->and($donate->page_id)->toBeNull();
});

it('builds the three level About menu with six second level items', function () {
    $this->seed(SiteStructureSeeder::class);

    $about = MenuItem::query()->where('location', MenuLocation::Header)->where('label', 'Hakkımızda')->firstOrFail();

    expect($about->children()->count())->toBe(6)
        ->and($about->children->pluck('label')->all())->toBe([
            'Biz Kimiz', 'Başkan\'dan Mesaj', 'Yönetim', 'Kurucularımız ve Önceki Dönem Başkanlarımız',
            'Temsilciliklerimiz', 'Tüzük ve Raporlar',
        ]);

    $outline = menuOutline(MenuLocation::Header);
    $start = array_search('Hakkımızda', $outline, true);

    expect(array_slice($outline, $start, 21))->toBe([
        'Hakkımızda',
        '  Biz Kimiz',
        '    Tarihçemiz',
        '    Değerlerimiz',
        '    Kamu Yararı Statüsü',
        '    Marmara Üniversitesi ve MÜMDER',
        '  Başkan\'dan Mesaj',
        '  Yönetim',
        '    Yönetim Kurulu',
        '    Denetim Kurulu',
        '    İstişare Kurulu',
        '    Komisyonlar',
        '  Kurucularımız ve Önceki Dönem Başkanlarımız',
        '  Temsilciliklerimiz',
        '    İl Temsilcilikleri',
        '    Ülke Temsilcilikleri',
        '  Tüzük ve Raporlar',
        'Burs',
        '  Burs Programı',
        '  Burs Başvurusu',
        '  Burs Ver',
    ]);

    expect(MenuItem::query()->where('label', 'Tarihçemiz')->firstOrFail()->level())->toBe(3);
});

it('builds the other header submenus and links the list pages by url', function () {
    $this->seed(SiteStructureSeeder::class);

    $children = fn (string $label): array => MenuItem::query()
        ->where('location', MenuLocation::Header)->where('label', $label)->firstOrFail()
        ->children->pluck('url', 'label')->all();

    expect($children('Faaliyetler'))->toBe([
        'Projeler' => '/faaliyetler/projeler',
        'Etkinlikler' => '/faaliyetler/etkinlikler',
    ])->and($children('Mezunlar'))->toBe([
        'Değerli Mezunlarımız' => '/mezunlar/degerli-mezunlarimiz',
        'Mezun Hikâyeleri' => '/mezunlar/mezun-hikayeleri',
        'Anlaşmalı Kurumlar' => '/mezunlar/anlasmali-kurumlar',
    ])->and($children('Medya'))->toBe([
        'Haberler' => '/medya/haberler',
        'Galeri' => '/medya/galeri',
        'Bülten' => '/medya/bulten',
    ]);

    $scholarship = MenuItem::query()->where('location', MenuLocation::Header)->where('label', 'Burs')->firstOrFail();

    expect($scholarship->children->map(fn (MenuItem $item): string => $item->page->path())->all())->toBe([
        '/burs/burs-programi', '/burs/burs-basvurusu', '/burs/burs-ver', '/burs/sikca-sorulan-sorular',
    ]);
});

it('gives group items without a page of their own the target of their first child', function () {
    $this->seed(SiteStructureSeeder::class);

    $group = fn (string $label): MenuItem => MenuItem::query()->where('location', MenuLocation::Header)->where('label', $label)->firstOrFail();

    foreach (['Biz Kimiz', 'Yönetim', 'Temsilciliklerimiz', 'Faaliyetler', 'Mezunlar', 'Medya'] as $label) {
        $item = $group($label);
        $first = $item->children()->ordered()->firstOrFail();

        expect([$item->page_id, $item->url])->toBe([$first->page_id, $first->url], $label);
    }
});

it('seeds the footer about column', function () {
    $this->seed(SiteStructureSeeder::class);

    $outline = menuOutline(MenuLocation::Footer);

    expect($outline)->toBe([
        'Hakkımızda',
        '  Biz Kimiz',
        '  Başkan\'dan Mesaj',
        '  Yönetim',
        '  Kurucularımız ve Önceki Dönem Başkanlarımız',
        '  Temsilciliklerimiz',
        '  Tüzük ve Raporlar',
        'Logo ve Basın Kiti', 'KVKK', 'Çerez Politikası',
    ])->and(MenuItem::query()->where('location', MenuLocation::Footer)->where('is_button', true)->count())->toBe(0);

    $about = MenuItem::query()->where('location', MenuLocation::Footer)->where('label', 'Hakkımızda')->firstOrFail();
    $headerAbout = MenuItem::query()->where('location', MenuLocation::Header)->where('label', 'Hakkımızda')->firstOrFail();

    expect($about->page->path())->toBe('/hakkimizda')
        ->and($about->children->map(fn (MenuItem $item): ?string => $item->targetUrl())->all())
        ->toBe($headerAbout->children->map(fn (MenuItem $item): ?string => $item->targetUrl())->all());
});

it('seeds the about description', function () {
    $this->seed(SiteStructureSeeder::class);

    $about = MenuItem::query()->where('location', MenuLocation::Header)->where('label', 'Hakkımızda')->firstOrFail();

    expect($about->description)->toBe('Derneğimizin tarihçesi, değerleri, kurulları ve temsilcilikleri.')
        ->and(MenuItem::query()->where('location', MenuLocation::Header)->whereNotNull('description')->count())->toBe(1)
        ->and(MenuItem::query()->where('location', MenuLocation::Footer)->whereNotNull('description')->count())->toBe(0);
});

it('fills a missing about description without touching other fields', function () {
    $this->seed(SiteStructureSeeder::class);

    $about = MenuItem::query()->where('location', MenuLocation::Header)->where('label', 'Hakkımızda')->firstOrFail();
    $about->description = null;
    $about->label = 'Hakkımızda';
    $about->saveQuietly();
    MenuItem::query()->whereKey($about->id)->toBase()->update(['updated_at' => '2020-01-01 00:00:00']);
    $before = $about->fresh()->only(['label', 'page_id', 'url', 'sort_order', 'parent_id', 'is_button', 'updated_at']);
    $count = MenuItem::query()->count();

    $this->seed(SiteStructureSeeder::class);

    $after = $about->fresh();

    expect($after->description)->toBe('Derneğimizin tarihçesi, değerleri, kurulları ve temsilcilikleri.')
        ->and($after->only(['label', 'page_id', 'url', 'sort_order', 'parent_id', 'is_button', 'updated_at']))->toEqual($before)
        ->and($after->updated_at->format('Y-m-d H:i:s'))->toBe('2020-01-01 00:00:00')
        ->and(MenuItem::query()->count())->toBe($count);

    // An edited description stays.
    $after->update(['description' => 'Düzenlendi.']);
    $this->seed(SiteStructureSeeder::class);

    expect($after->fresh()->description)->toBe('Düzenlendi.');
});

it('creates every fixed page as a draft with the placeholder body', function () {
    $this->seed(SiteStructureSeeder::class);

    $paths = Page::query()->get()->map(fn (Page $page): string => $page->path())->all();

    expect($paths)->toContain(
        '/hakkimizda', '/hakkimizda/tarihcemiz', '/hakkimizda/degerlerimiz', '/hakkimizda/kamu-yarari-statusu',
        '/hakkimizda/marmara-universitesi-ve-mumder', '/hakkimizda/baskandan-mesaj', '/hakkimizda/yonetim-kurulu',
        '/hakkimizda/denetim-kurulu', '/hakkimizda/istisare-kurulu', '/hakkimizda/komisyonlar',
        '/hakkimizda/kurucularimiz-ve-onceki-donem-baskanlarimiz', '/hakkimizda/il-temsilcilikleri',
        '/hakkimizda/ulke-temsilcilikleri', '/hakkimizda/tuzuk-ve-raporlar',
        '/burs', '/burs/burs-programi', '/burs/burs-basvurusu', '/burs/burs-ver', '/burs/sikca-sorulan-sorular',
        '/iletisim', '/uye-ol', '/destek-ol', '/kvkk', '/cerez-politikasi', '/logo-ve-basin-kiti',
    );

    Page::query()->each(function (Page $page): void {
        expect($page->status)->toBe(PublishStatus::Draft, $page->path())
            ->and($page->body)->toContain('İçerik hazırlanıyor.');
    });

    expect(Page::published()->count())->toBe(0);
});

it('assigns the templates and their options', function () {
    $this->seed(SiteStructureSeeder::class);

    $page = fn (string $slug): Page => Page::query()->where('slug', $slug)->firstOrFail();
    $board = fn (string $slug): int => Board::query()->where('slug', $slug)->firstOrFail()->id;

    expect($page('marmara-universitesi-ve-mumder'))
        ->template->toBe(PageTemplate::Board)
        ->template_options->toBe(['board_id' => $board('rektorlerimiz')])
        ->and($page('yonetim-kurulu')->template_options)->toBe(['board_id' => $board('yonetim-kurulu')])
        ->and($page('denetim-kurulu')->template_options)->toBe(['board_id' => $board('denetim-kurulu')])
        ->and($page('istisare-kurulu')->template_options)->toBe(['board_id' => $board('istisare-kurulu')])
        ->and($page('komisyonlar')->template)->toBe(PageTemplate::Default)
        ->and($page('kurucularimiz-ve-onceki-donem-baskanlarimiz')->template)->toBe(PageTemplate::Founders)
        ->and($page('il-temsilcilikleri'))->template->toBe(PageTemplate::Representatives)->template_options->toBe(['scope' => 'il'])
        ->and($page('ulke-temsilcilikleri')->template_options)->toBe(['scope' => 'ulke'])
        ->and($page('tuzuk-ve-raporlar')->template)->toBe(PageTemplate::Documents)
        ->and($page('logo-ve-basin-kiti'))->template->toBe(PageTemplate::Documents)->template_options->toBe(['category' => 'basin_kiti'])
        ->and($page('sikca-sorulan-sorular'))->template->toBe(PageTemplate::Faq)->template_options->toBe(['category' => 'burs'])
        ->and($page('iletisim')->template)->toBe(PageTemplate::Contact)
        ->and($page('burs-basvurusu'))->template->toBe(PageTemplate::Form)->template_options->toBe(['form_type' => 'burs'])
        ->and($page('burs-ver')->template_options)->toBe(['form_type' => 'bagis'])
        ->and($page('destek-ol')->template_options)->toBe(['form_type' => 'bagis'])
        ->and($page('uye-ol')->template_options)->toBe(['form_type' => 'uyelik'])
        ->and($page('tarihcemiz')->template)->toBe(PageTemplate::Default);
});

it('seeds without boards and leaves the board option empty', function () {
    Board::query()->forceDelete();

    $this->seed(SiteStructureSeeder::class);

    expect(Page::query()->where('slug', 'yonetim-kurulu')->firstOrFail())
        ->template->toBe(PageTemplate::Board)
        ->template_options->toBeNull();
});

it('keeps edits made in the panel when run again', function () {
    $this->seed(SiteStructureSeeder::class);

    Page::query()->where('slug', 'tarihcemiz')->update(['title' => 'Tarihçemiz (düzenlendi)', 'body' => '<p>Gerçek metin.</p>', 'status' => 'published']);
    Page::query()->where('slug', 'degerlerimiz')->firstOrFail()->delete();
    MenuItem::query()->where('label', 'Logo ve Basın Kiti')->where('location', MenuLocation::Footer)->delete();
    MenuItem::query()->where('label', 'KVKK')->update(['label' => 'Kişisel Verilerin Korunması']);

    $this->seed(SiteStructureSeeder::class);

    $page = Page::query()->where('slug', 'tarihcemiz')->firstOrFail();

    expect($page->title)->toBe('Tarihçemiz (düzenlendi)')
        ->and($page->body)->toBe('<p>Gerçek metin.</p>')
        ->and($page->status)->toBe(PublishStatus::Published)
        ->and(Page::onlyTrashed()->pluck('slug')->all())->toBe(['degerlerimiz'])
        ->and(MenuItem::query()->where('label', 'KVKK')->exists())->toBeFalse()
        ->and(MenuItem::query()->where('label', 'Kişisel Verilerin Korunması')->count())->toBe(1)
        ->and(MenuItem::query()->where('location', MenuLocation::Footer)->where('label', 'Logo ve Basın Kiti')->exists())->toBeFalse();
});

it('fills slugs and orders itself when model events are disabled', function () {
    $runner = new class extends Seeder
    {
        use WithoutModelEvents;

        public function run(): void
        {
            $this->call(SiteStructureSeeder::class);
        }
    };

    $runner->run();

    expect(Page::query()->where('slug', '')->orWhereNull('slug')->count())->toBe(0)
        ->and(Page::query()->where('slug', 'tarihcemiz')->firstOrFail()->path())->toBe('/hakkimizda/tarihcemiz')
        ->and(MenuItem::query()->where('location', MenuLocation::Header)->whereNull('parent_id')->ordered()->first()->label)->toBe('Hakkımızda')
        ->and(MenuItem::query()->where('location', MenuLocation::Header)->whereNull('parent_id')->where('label', 'Burs')->value('sort_order'))->toBe(2);
});

it('seeds no root page on a reserved slug', function () {
    $this->seed(SiteStructureSeeder::class);

    $roots = Page::withTrashed()->whereNull('parent_id')->pluck('slug')->all();

    expect(array_intersect($roots, PageForm::RESERVED_ROOT_SLUGS))->toBe([]);
});
