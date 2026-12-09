<?php

use App\Settings\GeneralSettings;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;

function homeHtml(): string
{
    return test()->get('/')->assertOk()->getContent();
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
        ->and(Blade::render('<x-layouts::site title="MÜMDER">içerik</x-layouts::site>'))->toContain('<title>MÜMDER</title>');
});

it('prints a full tab title when asked, and the home page uses it', function () {
    $page = Blade::render('<x-layouts::site title="Ana Sayfa" full-title="MÜMDER | Uzun ad">içerik</x-layouts::site>');

    expect($page)->toContain('<title>MÜMDER | Uzun ad</title>')
        ->and(homeHtml())->toContain('<title>MÜMDER | Marmara Üniversitesi Mezun ve Mensupları Derneği</title>');
});

it('declares Turkish', function () {
    expect(homeHtml())->toContain('<html lang="tr">');
});

it('serves the uploaded favicon and falls back when the upload is unavailable', function () {
    Storage::fake('public');
    $settings = app(GeneralSettings::class);
    $settings->favicon_path = 'settings/tab-icon.png';
    $settings->save();

    $this->get('/_site/simge')->assertRedirect(asset('images/marka/mumder-dikey.svg'));

    Storage::disk('public')->put('settings/tab-icon.png', 'image');
    $this->get('/_site/simge')->assertRedirect(Storage::disk('public')->url('settings/tab-icon.png'));
    $this->get('/')->assertOk()->assertSee('rel="icon" href="/_site/simge?v=', escape: false);
});

it('returns a branded Turkish 404 with recovery links', function () {
    $this->get('/olmayan-sayfa')->assertNotFound()
        ->assertSee('<html lang="tr">', escape: false)
        ->assertSee('Sayfa bulunamadı')
        ->assertSee('Ana sayfaya dön')
        ->assertDontSee('rel="canonical"', escape: false);
});

it('has a skip link to main', function (string $path) {
    $html = $this->get($path)->assertOk()->getContent();
    $xpath = xpath($html);

    expect($xpath->query('//a[@href="#icerik"]')->length)->toBe(1)
        ->and($xpath->query('//main[@id="icerik"]')->length)->toBe(1);
})->with(['/', '/_onizleme/bilesenler']);

it('showcase has one h1', function () {
    $html = $this->get('/_onizleme/bilesenler')->assertOk()->getContent();

    expect(xpath($html)->query('//h1')->length)->toBe(1);
});

it('does not load Livewire or panel assets on public pages', function (string $path) {
    $html = $this->get($path)->assertOk()->getContent();

    expect(strtolower($html))->not->toContain('livewire')->not->toContain('filament');
})->with(['/', '/_onizleme/bilesenler']);

it('prints the noindex meta only when asked', function () {
    expect(Blade::render('<x-layouts::site title="A" :noindex="true">x</x-layouts::site>'))
        ->toContain('<meta name="robots" content="noindex, nofollow">')
        ->and(homeHtml())->not->toContain('name="robots"');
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
