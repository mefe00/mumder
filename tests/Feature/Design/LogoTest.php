<?php

use App\Settings\GeneralSettings;
use Illuminate\Support\Facades\Blade;
use Tests\Support\Dom;

function setLogos(?string $dark, ?string $light): void
{
    $settings = app(GeneralSettings::class);
    $settings->logo_path = $dark;
    $settings->logo_light_path = $light;
    $settings->save();
}

function renderLogo(string $tone): string
{
    return Blade::render('<x-logo :tone="$tone" />', ['tone' => $tone]);
}

it('prints the dark logo image on the dark tone', function () {
    setLogos('settings/dark.png', 'settings/light.png');

    $html = renderLogo('dark');

    expect(Dom::count($html, '//a//img[contains(@src, "settings/dark.png")]'))->toBe(1)
        ->and(Dom::count($html, '//a//img[contains(@src, "settings/light.png")]'))->toBe(0)
        ->and(Dom::count($html, '//a//span'))->toBe(0);
});

it('prints the text logo on the dark tone when no dark logo is uploaded', function () {
    setLogos(null, 'settings/light.png');

    $html = renderLogo('dark');

    expect(Dom::count($html, '//a//img'))->toBe(0)
        ->and(Dom::count($html, '//a/span[contains(@class, "text-navy")][normalize-space()="MÜMDER"]'))->toBe(1);
});

it('prints the light logo image on the light tone', function () {
    setLogos('settings/dark.png', 'settings/light.png');

    $html = renderLogo('light');

    expect(Dom::count($html, '//a//img[contains(@src, "settings/light.png")]'))->toBe(1)
        ->and(Dom::count($html, '//a//img[contains(@src, "settings/dark.png")]'))->toBe(0)
        ->and(Dom::count($html, '//a//span'))->toBe(0);
});

it('prints the white text logo on the light tone when only the dark logo is uploaded', function () {
    setLogos('settings/dark.png', null);

    $html = renderLogo('light');

    expect(Dom::count($html, '//a//img'))->toBe(0)
        ->and(Dom::count($html, '//a/span[contains(@class, "text-white")][normalize-space()="MÜMDER"]'))->toBe(1);
});

it('gives the image its height up front and an alt text', function () {
    setLogos('settings/dark.png', null);

    expect(Dom::count(renderLogo('dark'), '//a//img[@height="40"][@alt="MÜMDER"]'))->toBe(1);
});
