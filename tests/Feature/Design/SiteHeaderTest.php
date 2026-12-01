<?php

use App\Enums\MenuLocation;
use App\Models\MenuItem;
use App\Support\SiteMenu;
use Database\Seeders\SiteStructureSeeder;
use Illuminate\Support\Facades\Blade;
use Tests\Support\Dom;

function renderHeader(?string $currentPath = null): string
{
    $menu = SiteMenu::tree(MenuLocation::Header, includeDrafts: true);

    return Blade::render('<x-site-header :menu="$menu" :current-path="$path" />', ['menu' => $menu, 'path' => $currentPath]);
}

beforeEach(fn () => $this->seed(SiteStructureSeeder::class));

it('renders the six top-level items and two buttons in order', function () {
    $html = renderHeader();

    expect(Dom::texts($html, '//nav[@aria-label="Ana menü"]/ul/li/*[self::a or self::button or self::span]'))
        ->toBe(['Hakkımızda', 'Burs', 'Faaliyetler', 'Mezunlar', 'Medya', 'İletişim'])
        ->and(Dom::texts($html, '//div[@data-header-buttons]//*[@data-variant]'))->toBe(['Üye Ol', 'Destek Ol']);
});

it('styles the buttons', function () {
    $html = renderHeader();

    expect(Dom::count($html, '//div[@data-header-buttons]//a[@data-variant="outline"][normalize-space()="Üye Ol"]'))->toBe(1)
        ->and(Dom::count($html, '//div[@data-header-buttons]//a[@data-variant="gold"][normalize-space()="Destek Ol"][@href="/destek-ol"]'))->toBe(1);
});

it('renders Hakkımızda as a two-level mega menu', function () {
    $html = renderHeader();

    $trigger = Dom::query($html, '//nav[@aria-label="Ana menü"]//button[normalize-space()="Hakkımızda"]');

    expect($trigger)->toHaveCount(1)
        ->and($trigger->item(0)->getAttribute('aria-expanded'))->toBe('false')
        ->and($trigger->item(0)->getAttribute('aria-controls'))->not->toBe('');

    $panel = '//*[@id="'.$trigger->item(0)->getAttribute('aria-controls').'"]';

    expect(Dom::count($html, $panel))->toBe(1)
        ->and(Dom::texts($html, $panel.'//*[@data-mega-heading]'))->toContain('Biz Kimiz', 'Yönetim')
        ->and(Dom::texts($html, $panel.'//*[@data-mega-column][.//*[@data-mega-heading][normalize-space()="Biz Kimiz"]]//ul//a'))
        ->toContain('Tarihçemiz', 'Değerlerimiz');
});

it('opens the other top-level items as single-column dropdowns', function () {
    $html = renderHeader();

    $trigger = Dom::query($html, '//nav[@aria-label="Ana menü"]//button[normalize-space()="Burs"]');
    $panel = '//*[@id="'.$trigger->item(0)->getAttribute('aria-controls').'"]';

    expect($trigger->item(0)->getAttribute('aria-expanded'))->toBe('false')
        ->and(Dom::texts($html, $panel.'//a'))->toBe(['Burs sayfası', 'Burs Programı', 'Burs Başvurusu', 'Burs Ver', 'Sıkça Sorulan Sorular'])
        ->and(Dom::count($html, $panel.'//*[@data-mega-intro]'))->toBe(0)
        ->and(Dom::count($html, '//nav[@aria-label="Ana menü"]//*[@role="menu" or @role="menuitem"]'))->toBe(0);
});

it('keeps the own page of a parent item reachable', function () {
    $html = renderHeader();

    $panelOf = fn (string $label) => '//*[@id="'.Dom::query($html, '//nav[@aria-label="Ana menü"]//button[normalize-space()="'.$label.'"]')->item(0)->getAttribute('aria-controls').'"]';

    // A dropdown opens with "{label} sayfası" ...
    expect(Dom::count($html, $panelOf('Burs').'//a[@data-panel-link][@href="/burs"][contains(normalize-space(), "Burs sayfası")]'))->toBe(1);

    // ... unless one of its children already is that page (Faaliyetler, Mezunlar and Medya open with their first child).
    foreach (['Faaliyetler', 'Mezunlar', 'Medya'] as $label) {
        expect(Dom::count($html, $panelOf($label).'//a[@data-panel-link]'))->toBe(0);
    }

    // The mega menu: the intro box carries the link, so the panel has no second one ...
    expect(Dom::count($html, $panelOf('Hakkımızda').'//a[@href="/hakkimizda"]'))->toBe(1)
        ->and(Dom::count($html, $panelOf('Hakkımızda').'//a[@data-panel-link]'))->toBe(0);

    // ... and without the box a link bar closes the panel.
    MenuItem::query()->where('label', 'Hakkımızda')->where('location', MenuLocation::Header)->update(['description' => null]);
    $bare = renderHeader();
    $bareLinks = '//*[@id="'.Dom::query($bare, '//nav[@aria-label="Ana menü"]//button[normalize-space()="Hakkımızda"]')->item(0)->getAttribute('aria-controls').'"]//a[@href="/hakkimizda"]';

    expect(Dom::count($bare, '//*[@data-mega-intro]'))->toBe(0)
        ->and(Dom::count($bare, $bareLinks))->toBe(1)
        ->and(Dom::count($bare, $bareLinks.'[@data-panel-link]'))->toBe(1);

    // The mobile drawer: the first entry of the accordion, Hakkımızda included.
    $drawer = '//*[@role="dialog"]//details[summary[normalize-space()="%s"]]//a[@data-panel-link]';

    expect(Dom::count($html, sprintf($drawer, 'Hakkımızda').'[@href="/hakkimizda"]'))->toBe(1)
        ->and(Dom::count($html, sprintf($drawer, 'Burs').'[@href="/burs"]'))->toBe(1)
        ->and(Dom::count($html, sprintf($drawer, 'Medya')))->toBe(0);
});

it('shows the menu description only when filled', function () {
    $html = renderHeader();

    expect(Dom::count($html, '//nav[@aria-label="Ana menü"]//*[@data-mega-intro]'))->toBe(1)
        ->and(Dom::texts($html, '//*[@data-mega-intro]'))->each->toContain(SiteStructureSeeder::ABOUT_DESCRIPTION)
        ->and(Dom::count($html, '//*[@data-mega-intro]//a[@href="/hakkimizda"][contains(normalize-space(), "Hakkımızda sayfası")]'))->toBe(1);

    MenuItem::query()->where('label', 'Hakkımızda')->where('location', MenuLocation::Header)->update(['description' => null]);

    expect(Dom::count(renderHeader(), '//*[@data-mega-intro]'))->toBe(0);
});

it('leaves the link out of the intro box when the item has no address', function () {
    MenuItem::query()->where('label', 'Hakkımızda')->where('location', MenuLocation::Header)->update(['page_id' => null, 'url' => null]);

    $html = renderHeader();

    expect(Dom::count($html, '//*[@data-mega-intro]'))->toBe(1)
        ->and(Dom::count($html, '//*[@data-mega-intro]//a'))->toBe(0);
});

it('marks the current page', function () {
    $html = renderHeader('hakkimizda/tarihcemiz');

    // Biz Kimiz (the column heading) and Tarihçemiz (below it) are the same page, so both carry the mark.
    expect(Dom::texts($html, '//nav[@aria-label="Ana menü"]//a[@aria-current="page"]'))->toBe(['Biz Kimiz', 'Tarihçemiz'])
        ->and(Dom::count($html, '//nav[@aria-label="Ana menü"]//button[normalize-space()="Hakkımızda"][contains(@class, "bg-sky")]'))->toBe(1)
        ->and(Dom::count(renderHeader(), '//*[@aria-current]'))->toBe(0);
});

it('marks a plain top-level link as the current page', function () {
    $html = renderHeader('iletisim');

    expect(Dom::count($html, '//nav[@aria-label="Ana menü"]//a[@aria-current="page"][normalize-space()="İletişim"]'))->toBe(1);
});

it('never prints an empty href for menu items without an address', function () {
    MenuItem::query()->where('label', 'İletişim')->where('location', MenuLocation::Header)->update(['page_id' => null, 'url' => null]);
    MenuItem::query()->where('label', 'Destek Ol')->where('location', MenuLocation::Header)->update(['page_id' => null, 'url' => null]);
    MenuItem::query()->where('label', 'Tarihçemiz')->where('location', MenuLocation::Header)->update(['page_id' => null, 'url' => null]);

    $html = renderHeader();

    expect($html)->not->toContain('href=""')
        ->and(Dom::count($html, '//a[not(@href)]'))->toBe(0)
        ->and(Dom::count($html, '//span[normalize-space()="İletişim"]'))->toBeGreaterThanOrEqual(1)
        ->and(Dom::texts($html, '//div[@data-header-buttons]//span[@data-variant]'))->toBe(['Destek Ol']);
});

it('has a labelled mobile menu toggle', function () {
    $html = renderHeader();

    $toggle = Dom::query($html, '//button[@data-mobile-toggle]');

    expect($toggle)->toHaveCount(1)
        ->and($toggle->item(0)->getAttribute('aria-expanded'))->toBe('false')
        ->and($toggle->item(0)->getAttribute('aria-controls'))->not->toBe('')
        ->and(trim($toggle->item(0)->textContent))->toBe('Menü')
        ->and(Dom::count($html, '//*[@id="'.$toggle->item(0)->getAttribute('aria-controls').'"][@role="dialog"][@aria-modal="true"][@aria-label="Menü"]'))->toBe(1)
        ->and(Dom::count($html, '//*[@role="dialog"]//button[@data-mobile-close][normalize-space()="Kapat"]'))->toBe(1)
        ->and(Dom::count($html, '//*[@role="dialog"]//nav[@aria-label="Mobil menü"]'))->toBe(1);
});

it('puts the buttons at the bottom of the mobile drawer without stretching them in a column', function () {
    $html = renderHeader();

    $buttons = '//*[@role="dialog"]//div[@data-drawer-buttons]';

    expect(Dom::count($html, $buttons.'//*[@data-variant][@data-size="md"]'))->toBe(2)
        ->and(Dom::texts($html, $buttons.'//*[@data-variant]'))->toBe(['Üye Ol', 'Destek Ol']);

    $classes = (string) Dom::query($html, $buttons)->item(0)->getAttribute('class');

    // In a vertical stack flex-1 would squash the buttons to their content height (the Görev 4/5 finding):
    // equal growth is only allowed once the row direction is set (sm:flex-row sm:*:flex-1).
    expect($classes)->toContain('flex-col')
        ->and($classes)->not->toMatch('/(^|\s)flex-1(\s|$)/');

    foreach (Dom::query($html, $buttons.'//*[@data-variant]') as $button) {
        expect($button->getAttribute('class'))->not->toMatch('/(^|\s)flex-1(\s|$)/')
            ->and($button->getAttribute('class'))->toContain('min-h-12');
    }
});

it('shows a small Destek Ol next to the menu toggle on mobile', function () {
    $html = renderHeader();

    expect(Dom::count($html, '//div[@data-mobile-bar]//a[@data-variant="gold"][@data-size="sm"][@href="/destek-ol"]'))->toBe(1);
});

it('lists the sub items in the mobile drawer as an accordion', function () {
    $html = renderHeader('burs/burs-ver');

    expect(Dom::count($html, '//*[@role="dialog"]//details'))->toBe(5)
        ->and(Dom::count($html, '//*[@role="dialog"]//details[@open]'))->toBe(1)
        ->and(Dom::texts($html, '//*[@role="dialog"]//details[@open]/summary'))->toBe(['Burs'])
        ->and(Dom::count($html, '//*[@role="dialog"]//a[@aria-current="page"]'))->toBe(1);
});

it('renders the logo through the logo component only', function () {
    $html = renderHeader();

    $logos = Dom::count($html, '//a[@aria-label="MÜMDER ana sayfa"][@href="/"]');

    // The header and the drawer each hold one logo, printed as an image with an alt text (never as standalone text).
    expect($logos)->toBe(2)
        ->and(Dom::count($html, '//a[@aria-label="MÜMDER ana sayfa"]/img[@alt="MÜMDER"]'))->toBe(2)
        ->and(substr_count($html, '>MÜMDER<'))->toBe(0);

    foreach (['site-header', 'nav/mega-menu', 'nav/dropdown', 'nav/mobile-menu', 'button'] as $file) {
        expect((string) file_get_contents(resource_path("views/components/{$file}.blade.php")))->not->toContain('MÜMDER');
    }
});

it('keeps the markup free of inline Alpine expressions', function () {
    $html = renderHeader();

    preg_match_all('/\s(x-[a-z:.-]+|@[a-z:.-]+|:[a-z-]+)="([^"]*)"/i', $html, $matches, PREG_SET_ORDER);

    expect($matches)->not->toBe([]);

    foreach ($matches as [, $name, $value]) {
        // Only names: a component name, a property or a method without arguments (x-cloak has no value).
        expect($value)->toMatch('/^[A-Za-z_][A-Za-z0-9_]*$/', "{$name}=\"{$value}\"");
    }
});

it('is the default header of the site layout', function () {
    $html = Blade::render('<x-layouts::site title="Örnek">içerik</x-layouts::site>');

    expect(Dom::count($html, '//header//nav[@aria-label="Ana menü"]'))->toBe(1)
        ->and(Dom::count($html, '//header//a[@aria-label="MÜMDER ana sayfa"]'))->toBeGreaterThanOrEqual(1);

    $custom = Blade::render(<<<'BLADE'
        <x-layouts::site title="Örnek">
            <x-slot:header>
                <header id="ozel">Özel</header>
            </x-slot:header>

            içerik
        </x-layouts::site>
        BLADE);

    expect(Dom::count($custom, '//header[@id="ozel"]'))->toBe(1)
        ->and(Dom::count($custom, '//nav[@aria-label="Ana menü"]'))->toBe(0);
});

it('keeps the mobile bar narrow enough for 320 and 360 px', function () {
    $html = renderHeader();

    // Logo, "Menü" and "Destek Ol" share one row: smaller gap and padding below 640 px, "Menü" icon-only (still read out) below 368 px.
    expect(Dom::count($html, '//header/div[contains(@class, "gap-2")][contains(@class, "sm:gap-4")][contains(@class, "rounded-full")]'))->toBe(1)
        ->and(Dom::count($html, '//*[@data-mobile-bar]//button[@data-mobile-toggle][contains(@class, "max-sm:px-3")]//span[contains(@class, "max-[26rem]:sr-only")][normalize-space()="Menü"]'))->toBe(1)
        ->and(Dom::count($html, '//*[@data-mobile-bar]//a[@data-variant="gold"][contains(@class, "max-sm:px-3")]'))->toBe(1)
        ->and(Dom::count($html, '//*[@data-mobile-bar][contains(@class, "shrink-0")]'))->toBe(1);
});

it('is a floating white pill: sticky, inset, rounded and shadowed, with the scroll state script', function () {
    $html = renderHeader();

    expect(Dom::count($html, '//header[@x-data="siteHeaderScroll"][@data-scrolled="false"][contains(@class, "sticky")][contains(@class, "top-3")]'))->toBe(1)
        ->and(Dom::count($html, '//header/div[contains(@class, "site-header-bar")][contains(@class, "rounded-full")][contains(@class, "bg-white")][contains(@class, "shadow-header")]'))->toBe(1)
        ->and(file_get_contents(resource_path('js/components/site-header-scroll.js')))->toContain("Alpine.data('siteHeaderScroll'");
});

it('opens the mega menu as a rounded panel with a navy intro box', function () {
    $html = renderHeader();

    expect(Dom::count($html, '//*[@id="ust-menu-panel-1"]//div[contains(@class, "rounded-xl")][contains(@class, "shadow-panel")]'))->toBe(1)
        ->and(Dom::count($html, '//*[@data-mega-intro][@data-surface="dark"][contains(@class, "ground-navy")]'))->toBe(1);
});
