<?php

use App\Settings\HomepageSettings;
use Illuminate\Support\Facades\Blade;
use Tests\Support\Dom;

it('renders the public benefit text verbatim', function () {
    $text = app(HomepageSettings::class)->public_benefit_text;

    $html = Blade::render('<x-band tone="muted" title="Kamu yararına çalışan dernek" :text="$text" />', ['text' => $text]);

    expect(Dom::texts($html, '//section//p[@data-band-text]'))->toBe([$text])
        ->and(Dom::texts($html, '//section//h2'))->toBe(['Kamu yararına çalışan dernek'])
        ->and($text)->toContain('5253 sayılı');
});

it('escapes the text', function () {
    $html = Blade::render('<x-band tone="tint" title="A" :text="$text" />', ['text' => '<script>alert(1)</script>']);

    expect($html)->not->toContain('<script>')->toContain('&lt;script&gt;');
});

it('has one look per tone', function (string $tone, string $surface, string $dark) {
    $html = Blade::render('<x-band :tone="$tone" title="Başlık" text="Metin" />', ['tone' => $tone]);

    expect(Dom::count($html, '//section[contains(@class, "'.$surface.'")]'))->toBe(1)
        ->and(Dom::count($html, '//section[@data-surface="dark"]'))->toBe($dark === 'dark' ? 1 : 0);
})->with([
    ['navy', 'bg-navy', 'dark'],
    ['muted', 'bg-surface-muted', 'light'],
    ['tint', 'bg-navy-tint', 'light'],
    ['white', 'bg-white', 'light'],
]);

it('rejects an unknown tone', function () {
    Blade::render('<x-band tone="red" title="A" />');
})->throws(Exception::class, 'Unknown band tone [red]');

it('puts the actions beside the text, the membership band', function () {
    $html = Blade::render(<<<'BLADE'
        <x-band tone="tint" title="Aramıza katılın" text="Üyelik başvurusu için formu doldurun.">
            <x-slot:actions><x-button href="/uye-ol">Üye Ol</x-button></x-slot:actions>
        </x-band>
        BLADE);

    expect(Dom::count($html, '//section//*[@data-band-actions]//a[@href="/uye-ol"][@data-variant="solid"]'))->toBe(1)
        ->and(Dom::count($html, '//section[@aria-labelledby]'))->toBe(1)
        ->and(Dom::count($html, '//h2[@id=//section/@aria-labelledby]'))->toBe(1);
});

it('has no actions area without actions, and no box, shadow or paper look', function () {
    $html = Blade::render('<x-band tone="muted" title="A" text="B" />');

    expect(Dom::count($html, '//*[@data-band-actions]'))->toBe(0)
        ->and($html)->not->toContain('shadow')->not->toContain('rotate');
});

it('derives the heading id from the title, the same on every render', function () {
    $render = fn (): string => Blade::render('<x-band tone="muted" title="Kamu yararına çalışan dernek" text="B" />');

    expect($render())->toBe($render())
        ->and(Dom::count($render(), '//section[@aria-labelledby="band-kamu-yararina-calisan-dernek"]//h2[@id="band-kamu-yararina-calisan-dernek"]'))->toBe(1);
});

it('takes an explicit id, so two bands with one title do not clash', function () {
    $html = Blade::render('<x-band id="ilk" title="Aynı" /><x-band id="ikinci" title="Aynı" />');

    expect(Dom::count($html, '//section[@aria-labelledby="ilk"]//h2[@id="ilk"]'))->toBe(1)
        ->and(Dom::count($html, '//section[@aria-labelledby="ikinci"]//h2[@id="ikinci"]'))->toBe(1);
});
