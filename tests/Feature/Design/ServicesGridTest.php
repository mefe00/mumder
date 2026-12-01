<?php

use Illuminate\Support\Facades\Blade;
use Tests\Support\Dom;

const SERVICES = [
    ['title' => 'Burs Programları', 'description' => 'İhtiyaç sahibi öğrencilerimize eğitim hayatlarında destek sağlıyoruz.', 'link' => '/burs'],
    ['title' => 'Networking', 'description' => 'Çok uzun bir açıklama metni. Çok uzun bir açıklama metni. Çok uzun bir açıklama metni. Çok uzun bir açıklama metni. Çok uzun bir açıklama metni.', 'link' => null],
];

function renderServices(array $services = SERVICES): string
{
    return Blade::render('<x-services-grid :services="$services" />', ['services' => $services]);
}

it('prints an ordered list with a two digit numeral and a heading per item', function () {
    $html = renderServices();

    expect(Dom::count($html, '//ol[@data-services-grid]/li'))->toBe(2)
        ->and(Dom::texts($html, '//ol/li/span[@aria-hidden="true"]'))->toBe(['01', '02'])
        ->and(Dom::texts($html, '//ol/li//h3'))->toBe(['Burs Programları', 'Networking']);
});

it('never cuts the description', function () {
    $html = renderServices();

    expect($html)->not->toContain('line-clamp')
        ->and(Dom::texts($html, '//ol/li[2]//p'))->toBe([SERVICES[1]['description']]);
});

it('links the title only when the service has a link', function () {
    $html = renderServices();

    expect(Dom::count($html, '//ol/li[1]//h3/a[@href="/burs"]'))->toBe(1)
        ->and(Dom::count($html, '//ol/li[2]//a'))->toBe(0);
});

it('prints nothing without services', function () {
    expect(trim(renderServices([])))->toBe('');
});
