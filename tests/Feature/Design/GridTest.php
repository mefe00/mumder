<?php

use Illuminate\Support\Facades\Blade;
use Tests\Support\Dom;

function gridClasses(string $attributes): string
{
    $html = Blade::render('<x-grid '.$attributes.'><li>a</li></x-grid>');

    return (string) Dom::query($html, '//ul')->item(0)?->getAttribute('class');
}

it('is one column on mobile, two from sm, and the given number from lg', function (string $cols, string $expected) {
    $classes = gridClasses('cols="'.$cols.'"');

    expect($classes)->toContain('grid-cols-1')->toContain('sm:grid-cols-2')->toContain($expected);
})->with([['2', 'sm:grid-cols-2'], ['3', 'lg:grid-cols-3'], ['4', 'lg:grid-cols-4']]);

it('has five columns only from xl and four on lg', function () {
    expect(gridClasses('cols="5"'))->toContain('lg:grid-cols-4')->toContain('xl:grid-cols-5')->not->toContain('lg:grid-cols-5');
});

it('can start with two columns on mobile for people', function () {
    expect(gridClasses('cols="5" mobile="2"'))->toContain('grid-cols-2')->not->toContain('grid-cols-1');
});

it('is a list with the list role and keeps its attributes', function () {
    $html = Blade::render('<x-grid cols="3" aria-label="Kartlar" class="mt-8"><li>a</li></x-grid>');

    expect(Dom::count($html, '//ul[@role="list"][@aria-label="Kartlar"][contains(@class, "mt-8")]/li'))->toBe(1);
});

it('rejects an unknown column count', function () {
    expect(fn () => Blade::render('<x-grid cols="7"><li>a</li></x-grid>'))->toThrow(Exception::class);
});
