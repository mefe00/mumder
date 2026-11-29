<?php

use Illuminate\Support\Facades\Blade;
use Tests\Support\Dom;

it('is lazy by default and eager on request', function () {
    $lazy = Blade::render('<x-image src="/a.webp" alt="Açıklama" />');
    $eager = Blade::render('<x-image src="/a.webp" alt="Açıklama" :eager="true" />');

    expect($lazy)->toContain('loading="lazy"')->toContain('decoding="async"')->not->toContain('fetchpriority')
        ->and($eager)->toContain('fetchpriority="high"')->not->toContain('loading="lazy"');
});

it('renders nothing without a src', function (?string $src) {
    expect(trim(Blade::render('<x-image :src="$src" alt="Açıklama" />', ['src' => $src])))->toBe('');
})->with([null, '']);

it('always prints an alt attribute, empty when the image is decorative', function () {
    expect(Blade::render('<x-image src="/a.webp" alt="Açıklama" />'))->toContain('alt="Açıklama"')
        ->and(Blade::render('<x-image src="/a.webp" />'))->toContain('alt=""');
});

it('writes srcset, sizes, width and height when given', function () {
    $html = Blade::render('<x-image src="/a.webp" srcset="/a-480.webp 480w, /a.webp 960w" sizes="50vw" alt="x" width="960" height="640" class="rounded-md" />');

    expect(Dom::count($html, '//img[@srcset="/a-480.webp 480w, /a.webp 960w"][@sizes="50vw"][@width="960"][@height="640"][contains(@class, "rounded-md")]'))->toBe(1);
});

it('leaves width and height out when they are not given and falls back to full-width sizes with a srcset', function () {
    $html = Blade::render('<x-image src="/a.webp" srcset="/a.webp 960w" alt="x" />');

    expect($html)->not->toContain('width=')->not->toContain('height=')->toContain('sizes="100vw"');
});

it('drops the alt to empty when it only repeats the text printed beside the image', function (string $alt) {
    $html = Blade::render('<x-image src="/a.webp" :alt="$alt" redundant-with="MÜMDER Genel Kurul Duyurusu" />', ['alt' => $alt]);

    expect($html)->toContain('alt=""');
})->with(['equal' => 'MÜMDER Genel Kurul Duyurusu', 'other case and spacing' => '  mümder  genel kurul duyurusu ', 'beginning of it' => 'MÜMDER Genel Kurul']);

it('keeps a different description even when a text is printed beside the image', function () {
    $html = Blade::render('<x-image src="/a.webp" alt="Salonda toplanan mezunlar" redundant-with="MÜMDER Genel Kurul Duyurusu" />');

    expect($html)->toContain('alt="Salonda toplanan mezunlar"');
});

it('keeps the alt when nothing is printed beside the image', function () {
    expect(Blade::render('<x-image src="/a.webp" alt="MÜMDER Genel Kurul Duyurusu" />'))->toContain('alt="MÜMDER Genel Kurul Duyurusu"');
});
