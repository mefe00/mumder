<?php

use Illuminate\Support\Facades\Blade;
use Tests\Support\Dom;

it('renders a link when href is given and a button otherwise', function () {
    $link = Blade::render('<x-button href="/destek-ol">Destek Ol</x-button>');
    $button = Blade::render('<x-button>Gönder</x-button>');

    expect(Dom::count($link, '//a[@href="/destek-ol"][normalize-space()="Destek Ol"]'))->toBe(1)
        ->and(Dom::count($link, '//button'))->toBe(0)
        ->and(Dom::count($button, '//button[@type="button"][normalize-space()="Gönder"]'))->toBe(1)
        ->and(Dom::count($button, '//a'))->toBe(0);
});

it('passes extra attributes', function () {
    $html = Blade::render('<x-button href="/x" id="ornek" aria-label="Örnek" data-test="evet" class="w-full">Metin</x-button>');

    expect(Dom::count($html, '//a[@id="ornek"][@aria-label="Örnek"][@data-test="evet"][contains(@class, "w-full")]'))->toBe(1);

    $submit = Blade::render('<x-button type="submit">Gönder</x-button>');

    expect(Dom::count($submit, '//button[@type="submit"]'))->toBe(1);
});

it('has solid, gold, outline, light, ghost and text variants in three sizes', function () {
    $solid = Blade::render('<x-button>A</x-button>');
    $outline = Blade::render('<x-button variant="outline" size="sm">A</x-button>');
    $text = Blade::render('<x-button variant="text">A</x-button>');

    expect(Dom::count($solid, '//button[@data-variant="solid"][@data-size="md"][contains(@class, "bg-navy")][contains(@class, "min-h-12")]'))->toBe(1)
        ->and(Dom::count($outline, '//button[@data-variant="outline"][@data-size="sm"][contains(@class, "border-navy")][contains(@class, "min-h-11")]'))->toBe(1)
        ->and(Dom::count($text, '//button[@data-variant="text"][contains(@class, "text-navy")]'))->toBe(1);
});

it('has pill buttons in gold, light and ghost looks', function (string $variant, string $classes) {
    $html = Blade::render('<x-button variant="'.$variant.'">A</x-button>');

    expect(Dom::count($html, '//button[@data-variant="'.$variant.'"][contains(@class, "rounded-full")][contains(@class, "'.$classes.'")]'))->toBe(1);
})->with([['gold', 'bg-gold'], ['light', 'bg-white'], ['ghost', 'border-white/80'], ['outline', 'border-navy']]);

it('throws on an unknown variant or size', function (string $attributes) {
    expect(fn () => Blade::render('<x-button '.$attributes.'>A</x-button>'))->toThrow(Exception::class);
})->with(['variant="red"', 'size="xl"']);

it('prints a plain span, never an empty href, when told to', function () {
    $html = Blade::render('<x-button as="span" variant="solid">Destek Ol</x-button>');

    expect(Dom::count($html, '//span[@data-variant="solid"]'))->toBe(1)
        ->and($html)->not->toContain('href=')
        ->and(Dom::count($html, '//button'))->toBe(0)
        ->and(Dom::count($html, '//span[contains(@class, "opacity-60")][contains(@class, "cursor-default")]'))->toBe(1)
        ->and($html)->not->toContain('hover:');
});
