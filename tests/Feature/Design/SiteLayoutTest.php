<?php

use Illuminate\Support\Facades\Blade;

function pageHtml(string $view): string
{
    return (string) test()->view($view);
}

function xpath(string $html): DOMXPath
{
    $document = new DOMDocument;
    libxml_use_internal_errors(true);
    $document->loadHTML('<?xml encoding="utf-8"?>'.$html);
    libxml_clear_errors();

    return new DOMXPath($document);
}

it('sets the tab title format', function () {
    $page = Blade::render('<x-layouts::site title="Örnek">içerik</x-layouts::site>');

    expect($page)->toContain('<title>Örnek | MÜMDER</title>')
        ->and(pageHtml('welcome'))->toContain('<title>MÜMDER</title>');
});

it('declares Turkish', function () {
    expect(pageHtml('welcome'))->toContain('<html lang="tr">');
});

it('has a skip link to main', function (string $path) {
    $html = $path === 'welcome' ? pageHtml('welcome') : $this->get($path)->assertOk()->getContent();
    $xpath = xpath($html);

    expect($xpath->query('//a[@href="#icerik"]')->length)->toBe(1)
        ->and($xpath->query('//main[@id="icerik"]')->length)->toBe(1);
})->with(['welcome', '/_onizleme/bilesenler']);

it('home has one h1', function () {
    expect(xpath(pageHtml('welcome'))->query('//h1')->length)->toBe(1)
        ->and(pageHtml('welcome'))->toContain('>MÜMDER</h1>');
});

it('showcase has one h1', function () {
    $html = $this->get('/_onizleme/bilesenler')->assertOk()->getContent();

    expect(xpath($html)->query('//h1')->length)->toBe(1);
});

it('does not load Livewire or panel assets on public pages', function (string $path) {
    $html = $path === 'welcome' ? pageHtml('welcome') : $this->get($path)->assertOk()->getContent();

    expect(strtolower($html))->not->toContain('livewire')->not->toContain('filament');
})->with(['welcome', '/_onizleme/bilesenler']);

it('prints the noindex meta only when asked', function () {
    expect(Blade::render('<x-layouts::site title="A" :noindex="true">x</x-layouts::site>'))
        ->toContain('<meta name="robots" content="noindex, nofollow">')
        ->and(pageHtml('welcome'))->not->toContain('name="robots"');
});

it('prints the default header and footer for empty slots, and the slots when given', function () {
    $bare = Blade::render('<x-layouts::site title="A">x</x-layouts::site>');
    $full = Blade::render(<<<'BLADE'
        <x-layouts::site title="A">
            <x-slot:header>
                <header>ÜST</header>
            </x-slot:header>

            içerik

            <x-slot:footer>
                <footer>ALT</footer>
            </x-slot:footer>
        </x-layouts::site>
        BLADE);

    expect($bare)->toContain('<nav aria-label="Ana menü"')->toContain('data-footer-legal')
        ->and($full)->toContain('<header>ÜST</header>')->toContain('<footer>ALT</footer>')
        ->and($full)->not->toContain('<nav aria-label="Ana menü"')->not->toContain('data-footer-legal');
});
