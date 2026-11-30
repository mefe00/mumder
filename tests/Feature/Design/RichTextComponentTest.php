<?php

use Illuminate\Support\Facades\Blade;
use Tests\Support\Dom;

it('cleans the html when printing', function () {
    $html = Blade::render('<x-rich-text :html="$body" />', [
        'body' => '<p onclick="alert(1)">Merhaba <strong>dünya</strong></p><script>alert(2)</script>',
    ]);

    expect($html)->toContain('<strong>dünya</strong>')
        ->and($html)->not->toContain('<script')
        ->and($html)->not->toContain('alert(')
        ->and($html)->not->toContain('onclick');
});

it('wraps the output in .rich-text', function () {
    $html = Blade::render('<x-rich-text :html="$body" />', ['body' => '<h2>Başlık</h2><p>Metin</p>']);

    expect(Dom::count($html, '//div[contains(concat(" ", normalize-space(@class), " "), " rich-text ")]/h2[normalize-space()="Başlık"]'))->toBe(1)
        ->and(Dom::count($html, '//div[contains(@class, "rich-text")]/p[normalize-space()="Metin"]'))->toBe(1);
});

it('prints nothing for an empty body', function () {
    expect(trim(Blade::render('<x-rich-text :html="$body" />', ['body' => null])))->toBe('')
        ->and(trim(Blade::render('<x-rich-text :html="$body" />', ['body' => '   '])))->not->toContain('rich-text');
});

it('does not print alignment classes or styles', function () {
    $html = Blade::render('<x-rich-text :html="$body" />', [
        'body' => '<p class="text-center" style="text-align: right" align="center">Ortalı</p><h2 style="text-align:center">Başlık</h2>',
    ]);

    expect($html)->toContain('Ortalı')
        ->and($html)->not->toContain('text-center')
        ->and($html)->not->toContain('text-align')
        ->and($html)->not->toContain('align="center"');
});

it('puts every table in a keyboard reachable scroll region', function () {
    $html = Blade::render('<x-rich-text :html="$body" />', [
        'body' => '<table><thead><tr><th>Ad</th><th>Görev</th></tr></thead><tbody><tr><td>Ayşe</td><td>Başkan</td></tr></tbody></table><p>Sonra</p>',
    ]);

    expect(Dom::count($html, '//div[@role="region"][@tabindex="0"][@aria-label][contains(@class, "overflow-x-auto")]/table'))->toBe(1)
        ->and(substr_count($html, '<table'))->toBe(1)
        ->and(substr_count($html, '</table>'))->toBe(1)
        ->and(Dom::count($html, '//div[contains(@class, "rich-text")]/p[normalize-space()="Sonra"]'))->toBe(1);
});

it('keeps links, lists and quotes', function () {
    $html = Blade::render('<x-rich-text :html="$body" />', [
        'body' => '<ul><li>Bir</li><li>İki</li></ul><blockquote><p>Alıntı</p></blockquote><p><a href="https://example.org/yazi">Bağlantı</a></p>',
    ]);

    expect(Dom::count($html, '//div[contains(@class, "rich-text")]/ul/li'))->toBe(2)
        ->and(Dom::count($html, '//blockquote/p[normalize-space()="Alıntı"]'))->toBe(1)
        ->and(Dom::count($html, '//a[@href="https://example.org/yazi"]'))->toBe(1);
});
