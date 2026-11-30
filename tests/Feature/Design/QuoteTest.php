<?php

use Illuminate\Support\Facades\Blade;
use Tests\Support\Dom;

it('uses figure, blockquote and figcaption', function () {
    $html = Blade::render('<x-quote text="Mezunlarımız bir arada oldukça derneğimiz güçlenir." name="Ayşe Yılmaz" role="Yönetim Kurulu Başkanı" photo-src="/foto.webp" photo-alt="Ayşe Yılmaz" href="/hakkimizda/baskandan-mesaj" />');

    expect(Dom::count($html, '//figure/blockquote/p[contains(@class, "text-2xl")][contains(@class, "font-serif")][contains(@class, "text-navy")]'))->toBe(1)
        ->and(Dom::texts($html, '//figure/blockquote/p'))->toBe(['Mezunlarımız bir arada oldukça derneğimiz güçlenir.'])
        ->and(Dom::count($html, '//figure/figcaption'))->toBe(1)
        ->and(Dom::texts($html, '//figcaption//*[@data-quote-name]'))->toBe(['Ayşe Yılmaz'])
        ->and(Dom::texts($html, '//figcaption//*[@data-quote-role]'))->toBe(['Yönetim Kurulu Başkanı'])
        ->and(Dom::count($html, '//figcaption//a[@href="/hakkimizda/baskandan-mesaj"][contains(normalize-space(), "Mesajın tamamı")]'))->toBe(1);
});

it('prints the opening mark as hidden text, not an icon', function () {
    $html = Blade::render('<x-quote text="Alıntı" name="Ayşe Yılmaz" />');

    expect(Dom::texts($html, '//blockquote//*[@aria-hidden="true"][contains(@class, "text-4xl")][contains(@class, "text-navy-soft")]'))->toBe(['“'])
        ->and(Dom::count($html, '//svg'))->toBe(0)
        ->and(Dom::count($html, '//img'))->toBe(0);
});

it('shows the photo in a round 96 px frame (112 px from 768 px)', function () {
    $html = Blade::render('<x-quote text="Alıntı" name="Ayşe Yılmaz" photo-src="/foto.webp" photo-alt="Ayşe Yılmaz, Başkan" />');

    expect(Dom::count($html, '//figcaption//*[@data-quote-photo][contains(@class, "rounded-full")][contains(@class, "size-24")][contains(@class, "md:size-28")]//img[@src="/foto.webp"][@alt="Ayşe Yılmaz, Başkan"][@loading="lazy"]'))->toBe(1)
        ->and(Dom::count($html, '//*[@data-initials]'))->toBe(0);
});

it('falls back to initials without a photo', function () {
    $html = Blade::render('<x-quote text="Alıntı" name="Av. ilker ışık" />');

    expect(Dom::texts($html, '//figcaption//*[@data-initials][@aria-hidden="true"]'))->toBe(['İI'])
        ->and(Dom::count($html, '//img'))->toBe(0);
});

it('has no link and no role line when they are not given', function () {
    $html = Blade::render('<x-quote text="Alıntı" name="Ayşe Yılmaz" />');

    expect(Dom::count($html, '//a'))->toBe(0)
        ->and(Dom::count($html, '//*[@data-quote-role]'))->toBe(0);
});

it('is at most 896 px wide', function () {
    expect(Blade::render('<x-quote text="A" name="B" />'))->toContain('max-w-4xl');
});
