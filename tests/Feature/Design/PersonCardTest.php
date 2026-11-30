<?php

use Illuminate\Support\Facades\Blade;
use Tests\Support\Dom;

it('falls back to initials without a photo', function () {
    $html = Blade::render('<x-person-card name="Ayşe Yılmaz" role="Üye" />');

    expect(Dom::texts($html, '//*[@data-initials]'))->toBe(['AY'])
        ->and(Dom::count($html, '//img'))->toBe(0);
});

it('skips titles when it makes the initials', function () {
    $html = Blade::render('<x-person-card name="Av. Hasan Kadıoğlu" role="Üye" />');

    expect(Dom::texts($html, '//*[@data-initials]'))->toBe(['HK']);
});

it('makes Turkish capitals from lower case names', function (string $name, string $initials) {
    expect(Dom::texts(Blade::render('<x-person-card :name="$name" role="Üye" />', ['name' => $name]), '//*[@data-initials]'))->toBe([$initials]);
})->with([['ilker ışık', 'İI'], ['şükrü çelik', 'ŞÇ'], ['ışıl', 'I'], ['av. ismail özer', 'İÖ']]);

it('uses one letter for a single name and keeps Turkish capitals', function () {
    expect(Dom::texts(Blade::render('<x-person-card name="İpek" role="Üye" />'), '//*[@data-initials]'))->toBe(['İ']);
});

it('shows the photo, lazily and with an empty alt because the name is printed next to it', function () {
    $html = Blade::render('<x-person-card name="Ayşe Yılmaz" role="Başkan" photo-src="/foto.webp" />');

    expect(Dom::count($html, '//*[@data-person-photo]//img[@src="/foto.webp"][@alt=""][@loading="lazy"]'))->toBe(1)
        ->and(Dom::count($html, '//*[@data-initials]'))->toBe(0);
});

it('prints the name and the role', function () {
    $html = Blade::render('<x-person-card name="MEHMET GENÇ" role="ANKARA TEMSİLCİSİ" />');

    expect($html)->toContain('MEHMET GENÇ')->toContain('ANKARA TEMSİLCİSİ');
});

it('is not a link without an href', function () {
    expect(Dom::count(Blade::render('<x-person-card name="Ayşe Yılmaz" role="Üye" />'), '//a'))->toBe(0);
});

it('is fully clickable when href is given', function () {
    $html = Blade::render('<x-person-card name="Ayşe Yılmaz" role="Üye" href="/hakkimizda/yonetim-kurulu" />');

    expect(Dom::count($html, '//article//a'))->toBe(1)
        ->and(Dom::count($html, '//article//a[@href="/hakkimizda/yonetim-kurulu"][contains(@class, "after:inset-0")]'))->toBe(1)
        ->and($html)->toContain('has-focus-visible:outline-2');
});

it('draws the focus ring navy on a light surface and white inside a dark one, and zooms with a native scale step', function () {
    $html = Blade::render('<x-person-card name="Ayşe Yılmaz" photo-src="/a.jpg" />');

    expect($html)->toContain('has-focus-visible:outline-navy')
        ->and($html)->toContain('in-data-[surface=dark]:has-focus-visible:outline-white')
        ->and($html)->toContain('motion-safe:group-hover:scale-103')
        ->and($html)->not->toContain('scale-[');
});
