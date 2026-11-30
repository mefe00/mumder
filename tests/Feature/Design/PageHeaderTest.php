<?php

use Illuminate\Support\Facades\Blade;
use Tests\Support\Dom;

function renderPageHeader(string $attributes = '', array $data = []): string
{
    return Blade::render('<x-page-header title="Yönetim Kurulu" '.$attributes.' />', $data);
}

const BOARD_TRAIL = [
    ['label' => 'Hakkımızda', 'url' => '/hakkimizda'],
    ['label' => 'Yönetim', 'url' => '/hakkimizda/yonetim'],
    ['label' => 'Yönetim Kurulu', 'url' => null],
];

it('renders one h1, the lead and the breadcrumb', function () {
    $html = renderPageHeader('lead="Derneğimizin 2026-2028 dönemi yönetim kurulu." :breadcrumbs="$trail"', ['trail' => BOARD_TRAIL]);

    expect(Dom::count($html, '//h1'))->toBe(1)
        ->and(Dom::texts($html, '//h1'))->toBe(['Yönetim Kurulu'])
        ->and(Dom::texts($html, '//header//p[@data-page-lead]'))->toBe(['Derneğimizin 2026-2028 dönemi yönetim kurulu.'])
        ->and(Dom::count($html, '//header//nav[@aria-label="Sayfa yolu"]//ol'))->toBe(1)
        ->and(Dom::count($html, '//h1[contains(@class, "text-3xl")]'))->toBe(1);
});

it('prepends Ana Sayfa and marks the last item current', function () {
    $html = renderPageHeader(':breadcrumbs="$trail"', ['trail' => BOARD_TRAIL]);

    expect(Dom::texts($html, '//nav[@aria-label="Sayfa yolu"]//li'))->toBe(['Ana Sayfa /', 'Hakkımızda /', 'Yönetim /', 'Yönetim Kurulu'])
        ->and(Dom::count($html, '//nav//li/a[@href="/"][normalize-space()="Ana Sayfa"]'))->toBe(1)
        ->and(Dom::count($html, '//nav//li/a[@href="/hakkimizda/yonetim"]'))->toBe(1)
        ->and(Dom::count($html, '//nav//li[last()]/*[@aria-current="page"][normalize-space()="Yönetim Kurulu"]'))->toBe(1)
        ->and(Dom::count($html, '//nav//a[@aria-current]'))->toBe(0)
        ->and(Dom::count($html, '//nav//*[@aria-current="page"]'))->toBe(1);
});

it('prints no breadcrumb and no lead when there is none', function () {
    $html = renderPageHeader();

    expect(Dom::count($html, '//nav'))->toBe(0)
        ->and(Dom::count($html, '//*[@data-page-lead]'))->toBe(0)
        ->and(Dom::count($html, '//h1'))->toBe(1);
});

it('can print the title as a lower heading when the page already has its h1 (the showcase)', function () {
    $html = renderPageHeader(':level="4"');

    expect(Dom::count($html, '//h1'))->toBe(0)
        ->and(Dom::texts($html, '//h4'))->toBe(['Yönetim Kurulu']);
});

it('keeps the strip thin: py-8 and no tall minimum', function () {
    $html = renderPageHeader();

    expect(Dom::count($html, '//header[contains(@class, "py-8")]'))->toBe(1)
        ->and($html)->not->toContain('min-h-');
});
