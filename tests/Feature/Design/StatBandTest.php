<?php

use Illuminate\Support\Facades\Blade;
use Tests\Support\Dom;

const STATS = [
    ['value' => '5.000+', 'label' => 'Üye'],
    ['value' => '40+', 'label' => 'Yıllık geçmiş'],
    ['value' => '81', 'label' => 'İl temsilciliği'],
    ['value' => '120', 'label' => 'Etkinlik'],
];

function renderStats(array $stats = STATS): string
{
    return Blade::render('<x-stat-band title="Sayılarla MÜMDER" :stats="$stats" />', ['stats' => $stats]);
}

it('uses a description list with value and label', function () {
    $html = renderStats();

    expect(Dom::count($html, '//section//dl'))->toBe(1)
        ->and(Dom::texts($html, '//dl//dt'))->toBe(['Üye', 'Yıllık geçmiş', 'İl temsilciliği', 'Etkinlik'])
        ->and(Dom::texts($html, '//dl//dd'))->toBe(['5.000+', '40+', '81', '120'])
        ->and(Dom::count($html, '//dl/div[dt and dd]'))->toBe(4)
        ->and(Dom::count($html, '//dl/div[contains(@class, "flex-col-reverse")]'))->toBe(4)
        ->and(Dom::texts($html, '//section//h2'))->toBe(['Sayılarla MÜMDER']);
});

it('renders on the navy surface, with big gold-light serif figures in lit cells and navy-line labels', function () {
    $html = renderStats();

    expect(Dom::count($html, '//section[@data-surface="dark"][contains(@class, "ground-navy")]'))->toBe(1)
        ->and(Dom::count($html, '//dd[contains(@class, "text-figure")][contains(@class, "font-serif")][contains(@class, "text-gold-light")]'))->toBe(4)
        ->and(Dom::count($html, '//dt[contains(@class, "text-navy-line")][contains(@class, "text-base")]'))->toBe(4)
        ->and(Dom::count($html, '//dl/div[contains(@class, "rounded-lg")][contains(@class, "ring-1")]'))->toBe(4)
        ->and(Dom::count($html, '//h2[contains(@class, "text-white")][contains(@class, "text-3xl")]'))->toBe(1)
        ->and(Dom::count($html, '//section//span[@aria-hidden="true"][contains(@class, "title-bar")]'))->toBe(0);
});

it('takes the number of columns from the number of stats', function (int $count, string $class) {
    $html = renderStats(array_slice(STATS, 0, $count));

    expect(Dom::count($html, '//dl[contains(@class, "'.$class.'")]'))->toBe(1);
})->with([[2, 'lg:grid-cols-2'], [3, 'lg:grid-cols-3'], [4, 'lg:grid-cols-4']]);

it('prints nothing without stats', function () {
    expect(trim(renderStats([])))->toBe('');
});

it('lets long figures wrap or step down instead of overflowing a narrow cell', function () {
    $html = renderStats([['value' => '125.000+', 'label' => 'Üye'], ['value' => '12.500+', 'label' => 'Etkinlik']]);

    expect(Dom::count($html, '//dd[contains(@class, "break-words")][contains(@class, "max-[23rem]:text-3xl")]'))->toBe(2)
        ->and(Dom::count($html, '//dl/div[contains(@class, "min-w-0")]'))->toBe(2);
});

it('prints the eyebrow slot above the heading', function () {
    $html = Blade::render('<x-stat-band title="Sayılarla MÜMDER" :stats="$stats"><x-slot:eyebrow><p data-note>Yer tutucu</p></x-slot:eyebrow></x-stat-band>', ['stats' => STATS]);

    expect(Dom::count($html, '//section//*[@data-note]/following-sibling::h2'))->toBe(1);
});

it('derives the heading id from the title, the same on every render', function () {
    expect(renderStats())->toBe(renderStats())
        ->and(Dom::count(renderStats(), '//section[@aria-labelledby="stat-band-sayilarla-mumder"]//h2[@id="stat-band-sayilarla-mumder"]'))->toBe(1);
});

it('takes an explicit id', function () {
    $html = Blade::render('<x-stat-band id="rakamlar" title="Sayılarla MÜMDER" :stats="$stats" />', ['stats' => STATS]);

    expect(Dom::count($html, '//section[@aria-labelledby="rakamlar"]//h2[@id="rakamlar"]'))->toBe(1);
});
