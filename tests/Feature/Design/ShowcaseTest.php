<?php

/** @return array<string, string> colour token name => hex, as written in the @theme block of resources/css/app.css */
function themeColors(): array
{
    preg_match_all('/--color-([a-z-]+):\s*(#[0-9a-f]{6});/i', (string) file_get_contents(resource_path('css/app.css')), $matches, PREG_SET_ORDER);

    return collect($matches)->mapWithKeys(fn (array $match) => [$match[1] => strtoupper($match[2])])->all();
}

it('shows every colour token with its name and hex, as defined in app.css', function () {
    $colors = themeColors();

    expect($colors)->toHaveCount(11);

    $html = $this->get('/_onizleme/bilesenler')->assertOk()->getContent();

    foreach ($colors as $name => $hex) {
        // The name sits in its own paragraph and the hex in the one after it.
        expect($html)->toMatch('/<p class="font-semibold text-ink">'.preg_quote($name, '/').'<\/p>\s*<p class="[^"]*">'.preg_quote($hex, '/').'<\/p>/');
    }
});

it('keeps the brand colour and the display step in the tokens', function () {
    $css = (string) file_get_contents(resource_path('css/app.css'));

    expect(themeColors()['navy'])->toBe('#003366')
        ->and($css)->toContain('--text-4xl: 2.5rem;')
        ->and($css)->toContain('--text-4xl: 3.5rem;')
        ->and($css)->toContain('--text-4xl--line-height: 1.05;')
        ->and($css)->toContain('--text-4xl--letter-spacing: -0.01em;')
        ->and($css)->toContain('--font-sans--font-feature-settings: "cv05";')
        ->and($css)->toContain("@import './fonts.css';");
});

it('lists every scale step, spacing step and icon', function () {
    $html = $this->get('/_onizleme/bilesenler')->assertOk()->getContent();

    foreach (['sm', 'base', 'lg', 'xl', '2xl', '3xl', '4xl'] as $step) {
        expect($html)->toContain('<span class="font-semibold text-ink">'.$step.'</span>');
    }

    foreach (['menu', 'close', 'chevron-down', 'chevron-right', 'arrow-left', 'arrow-right', 'pause', 'play', 'external', 'instagram', 'facebook', 'linkedin', 'x', 'youtube', 'nsosyal'] as $icon) {
        expect($html)->toContain('<p class="mt-3 text-sm text-ink">'.$icon.'</p>');
    }
});
