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

it('prints the official dark logo on the dark tone when no dark logo is uploaded', function () {
    setLogos(null, 'settings/light.png');

    $html = renderLogo('dark');

    expect(Dom::count($html, '//a//img[contains(@src, "images/marka/mumder-yatay.svg")][@alt="MÜMDER"]'))->toBe(1)
        ->and(Dom::count($html, '//a//img[contains(@src, "settings/light.png")]'))->toBe(0)
        ->and(Dom::count($html, '//a//span'))->toBe(0);
});

it('prints the light logo image on the light tone', function () {
    setLogos('settings/dark.png', 'settings/light.png');

    $html = renderLogo('light');

    expect(Dom::count($html, '//a//img[contains(@src, "settings/light.png")]'))->toBe(1)
        ->and(Dom::count($html, '//a//img[contains(@src, "settings/dark.png")]'))->toBe(0)
        ->and(Dom::count($html, '//a//span'))->toBe(0);
});

it('prints the official white logo on the light tone when only the dark logo is uploaded', function () {
    setLogos('settings/dark.png', null);

    $html = renderLogo('light');

    expect(Dom::count($html, '//a//img[contains(@src, "images/marka/mumder-yatay-beyaz.svg")][@alt="MÜMDER"]'))->toBe(1)
        ->and(Dom::count($html, '//a//img[contains(@src, "settings/dark.png")]'))->toBe(0);
});

it('has the official logo files, the white one with no navy or grey left in it', function () {
    foreach (['yatay', 'dikey'] as $form) {
        $dark = (string) file_get_contents(public_path("images/marka/mumder-{$form}.svg"));
        $white = (string) file_get_contents(public_path("images/marka/mumder-{$form}-beyaz.svg"));

        expect($dark)->toContain('#223f72')->toContain('#918f90')
            ->and($white)->toContain('#ffffff')->not->toContain('#223f72')->not->toContain('#918f90');
    }
});

it('gives the image its ratio up front and an alt text', function () {
    setLogos('settings/dark.png', null);
    expect(Dom::count(renderLogo('dark'), '//a//img[@width="145"][@height="46"][@alt="MÜMDER"]'))->toBe(1);

    setLogos(null, null);
    expect(Dom::count(renderLogo('dark'), '//a[@aria-label="MÜMDER ana sayfa"]//img[@width="145"][@height="46"][@alt="MÜMDER"]'))->toBe(1);
});

it('shrinks the header logo below the named breakpoints, with no arbitrary value', function () {
    setLogos(null, null);

    $html = Blade::render('<x-logo size="lg" />');

    expect(Dom::count($html, '//a//img[contains(@class, "max-xs:h-9")][contains(@class, "max-2xs:h-8")]'))->toBe(1)
        ->and($html)->not->toContain('max-[');
});
