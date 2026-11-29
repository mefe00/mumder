<?php

/** @return list<string> the @font-face blocks of resources/css/fonts.css */
function fontFaceBlocks(): array
{
    preg_match_all('/@font-face\s*\{[^}]*\}/', (string) file_get_contents(resource_path('css/fonts.css')), $matches);

    return $matches[0];
}

it('declares exactly the ten latin and latin-ext faces', function () {
    $blocks = fontFaceBlocks();

    expect($blocks)->toHaveCount(10);

    $faces = [];

    foreach ($blocks as $block) {
        preg_match("/font-family: '([^']+)'/", $block, $family);
        preg_match('/font-weight: (\d+)/', $block, $weight);
        preg_match('/files\/[\w-]+?-(latin(?:-ext)?)-\d+-normal\.woff2/', $block, $subset);

        $faces[] = "{$family[1]} {$weight[1]} {$subset[1]}";
    }

    sort($faces);

    expect($faces)->toBe([
        'Inter 400 latin', 'Inter 400 latin-ext', 'Inter 500 latin', 'Inter 500 latin-ext', 'Inter 600 latin', 'Inter 600 latin-ext',
        'Source Serif 4 400 latin', 'Source Serif 4 400 latin-ext', 'Source Serif 4 600 latin', 'Source Serif 4 600 latin-ext',
    ]);
});

it('gives every face a unicode-range and swap, and ships woff2 only', function () {
    foreach (fontFaceBlocks() as $block) {
        expect($block)->toMatch('/unicode-range:\s*U\+[0-9A-F]/')
            ->and($block)->toContain('font-display: swap')
            ->and($block)->toContain("format('woff2')")
            ->and($block)->not->toContain("format('woff')");
    }
});

it('keeps basic Latin in the latin faces only', function () {
    // Without a unicode-range the last declared face (latin-ext) would win for every character.
    foreach (fontFaceBlocks() as $block) {
        preg_match('/-(latin(?:-ext)?)-\d+-normal/', $block, $subset);
        preg_match('/unicode-range:\s*([^;]+);/', $block, $range);

        if ($subset[1] === 'latin') {
            expect($range[1])->toStartWith('U+0000-00FF');
        } else {
            expect($range[1])->toStartWith('U+0100');
        }
    }
});

it('is loaded by the app stylesheet, which is the only entry besides the script', function () {
    expect(file_get_contents(resource_path('css/app.css')))->toContain("@import './fonts.css';");

    // No other stylesheet or CDN may bring in a font.
    $css = collect(glob(resource_path('css/*.css')))->map(basename(...))->sort()->values()->all();

    expect($css)->toBe(['app.css', 'fonts.css'])
        ->and(file_get_contents(resource_path('css/fonts.css')))->not->toMatch('/https?:\/\//');
});
