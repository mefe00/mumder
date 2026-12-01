<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Tests\Support\Dom;

function renderCard(string $attributes = '', array $data = []): string
{
    return Blade::render('<x-card href="/medya/haberler/ornek" title="Örnek haber" '.$attributes.' />', $data);
}

it('is fully clickable through a single link', function () {
    $html = renderCard(':image-src="$src" image-alt="Kapak" excerpt="Özet metni"', ['src' => '/kapak.webp']);

    expect(Dom::count($html, '//article//a'))->toBe(1)
        ->and(Dom::count($html, '//article//button'))->toBe(0)
        ->and(Dom::count($html, '//article//h3/a[@href="/medya/haberler/ornek"]'))->toBe(1)
        ->and($html)->toContain('after:absolute')->toContain('after:inset-0');
});

it('renders the date in Turkish', function () {
    $html = renderCard(':date="$date"', ['date' => Carbon::parse('2026-11-29 12:00:00', 'Europe/Istanbul')]);

    expect(Dom::count($html, '//article//time[@datetime="2026-11-29"]'))->toBe(1)
        ->and(Dom::texts($html, '//article//time'))->toBe(['29 Kasım 2026']);
});

it('renders without an image box when there is no image', function () {
    $html = renderCard('excerpt="Özet"');

    expect(Dom::count($html, '//article//img'))->toBe(0)
        ->and(Dom::count($html, '//*[@data-card-media]'))->toBe(0);
});

it('shows the image box, with a lazy image, when there is an image', function () {
    $html = renderCard(':image-src="$src" image-alt="Kapak görseli"', ['src' => '/kapak.webp']);

    expect(Dom::count($html, '//*[@data-card-media]//img[@alt="Kapak görseli"][@loading="lazy"]'))->toBe(1)
        ->and($html)->toContain('scale-103')->toContain('motion-safe:');
});

it('shows a picture whole: its blurred copy fills the box and the picture is object-contain', function () {
    $html = renderCard(':image-src="$src" image-alt="Kapak"', ['src' => '/afis.webp']);

    expect(Dom::count($html, '//*[@data-card-media]//img[@data-media-blur][@aria-hidden="true"][@alt=""][contains(@class, "media-blur")]'))->toBe(1)
        ->and(Dom::count($html, '//*[@data-card-media]//img[not(@data-media-blur)][contains(@class, "media-main")]'))->toBe(1);
});

it('shows a photo (poster=false) filling the frame, without a blurred copy', function () {
    $html = renderCard(':image-src="$src" image-alt="Kapak" :poster="false"', ['src' => '/foto.webp']);

    expect(Dom::count($html, '//*[@data-card-media][@data-poster="false"]//img[@data-media-blur]'))->toBe(0)
        ->and(Dom::count($html, '//*[@data-card-media]//img[contains(@class, "media-main")][contains(@class, "object-cover")]'))->toBe(1);
});

it('shows a poster (poster=true) whole over a navy-tinted blurred copy', function () {
    $html = renderCard(':image-src="$src" image-alt="Kapak" :poster="true"', ['src' => '/afis.webp']);

    expect(Dom::count($html, '//*[@data-card-media][@data-poster="true"][contains(@class, "media-poster")]//img[@data-media-blur]'))->toBe(1)
        ->and(Dom::count($html, '//*[@data-card-media]//img[contains(@class, "media-main")][contains(@class, "object-cover")]'))->toBe(0);
});

it('shows a picture of unknown shape (poster=null) whole, never cropped', function () {
    $html = renderCard(':image-src="$src" image-alt="Kapak" :poster="null"', ['src' => '/bilinmeyen.webp']);

    expect(Dom::count($html, '//*[@data-card-media][not(@data-poster)]//img[@data-media-blur]'))->toBe(1)
        ->and(Dom::count($html, '//*[@data-card-media]//img[contains(@class, "media-main")][contains(@class, "object-cover")]'))->toBe(0);
});

it('narrows the picture side of a feature card to 2/5 for a poster and keeps 3/5 for a photo', function () {
    $poster = renderCard('variant="feature" :image-src="$src" :poster="true"', ['src' => '/afis.webp']);
    $photo = renderCard('variant="feature" :image-src="$src" :poster="false"', ['src' => '/foto.webp']);

    expect(Dom::count($poster, '//*[@data-card-media][contains(@class, "@2xl:w-2/5")]'))->toBe(1)
        ->and(Dom::count($photo, '//*[@data-card-media][contains(@class, "@2xl:w-3/5")]'))->toBe(1);
});

it('has a spot variant for the side of a hero, with a label chip, the date, the place and closing words', function () {
    $html = Blade::render('<x-card variant="spot" href="/faaliyetler/etkinlikler" title="Geleneksel İftar" label="Son etkinlik" :date="$date" meta="Kartal" cta="Tüm etkinlikler" :image-src="$src" />', ['date' => Carbon::parse('2026-02-25'), 'src' => '/afis.webp']);

    expect(Dom::count($html, '//article[@data-variant="spot"]//a'))->toBe(1)
        ->and(Dom::texts($html, '//article//p/span[contains(@class, "rounded-full")]'))->toBe(['Son etkinlik'])
        ->and(Dom::texts($html, '//article//time'))->toBe(['25 Şubat 2026'])
        ->and($html)->toContain('Kartal')->toContain('Tüm etkinlikler');
});

it('clamps long titles', function () {
    $html = Blade::render('<x-card href="/x" :title="$title" />', ['title' => str_repeat('Uzun başlık ', 17)]);

    expect(mb_strlen(str_repeat('Uzun başlık ', 17)))->toBeGreaterThan(200)
        ->and(Dom::count($html, '//article//h3[contains(@class, "line-clamp-3")]'))->toBe(1);
});

it('clamps the excerpt too, and keeps equal height through h-full flex-col', function () {
    $html = renderCard('excerpt="Özet"');

    expect(Dom::count($html, '//article[contains(@class, "h-full")][contains(@class, "flex-col")]'))->toBe(1)
        ->and(Dom::count($html, '//article//p[contains(@class, "line-clamp-3")]'))->toBe(1);
});

it('shows a typographic card without an image', function () {
    $html = renderCard(':date="$date" excerpt="Özet"', ['date' => Carbon::parse('2026-11-29')]);

    expect(Dom::count($html, '//article[@data-card="typographic"][contains(@class, "bg-navy")]'))->toBe(1)
        ->and(Dom::count($html, '//article//h3[contains(@class, "text-white")][contains(@class, "line-clamp-3")]'))->toBe(1)
        ->and(Dom::count($html, '//article//time[contains(@class, "text-navy-line")]'))->toBe(1);
});

it('keeps the single link and the clamp in the feature and compact variants', function (string $variant, string $titleClass) {
    $html = renderCard('variant="'.$variant.'" :image-src="$src" excerpt="Özet"', ['src' => '/kapak.webp']);

    expect(Dom::count($html, '//article[@data-variant="'.$variant.'"]'))->toBe(1)
        ->and(Dom::count($html, '//article//a'))->toBe(1)
        ->and(Dom::count($html, '//article//h3[contains(@class, "'.$titleClass.'")][contains(@class, "line-clamp-3")]'))->toBe(1);
})->with([['feature', 'text-2xl'], ['compact', 'text-lg']]);

it('has no excerpt in the compact variant and a horizontal layout', function () {
    $html = renderCard('variant="compact" :image-src="$src" excerpt="Özet"', ['src' => '/kapak.webp']);

    expect($html)->not->toContain('Özet')
        ->and(Dom::count($html, '//article[contains(@class, "flex-row")]'))->toBe(1)
        ->and(Dom::count($html, '//*[@data-card-media][contains(@class, "aspect-4/3")]'))->toBe(1);
});

it('puts a visible focus ring around the whole card and underlines the title on hover and focus', function () {
    $html = renderCard();

    expect($html)->toContain('has-focus-visible:outline-2')
        ->and($html)->toContain('group-hover:decoration-current')
        ->and($html)->toContain('group-has-focus-visible:decoration-current');
});

it('uses the heading level that is asked for', function () {
    expect(Dom::count(renderCard('level="4"'), '//article//h4/a'))->toBe(1);
});

it('rejects an unknown variant', function () {
    expect(fn () => renderCard('variant="huge"'))->toThrow(Exception::class);
});

it('drops the cover alt when it equals the title and keeps a different description', function () {
    $same = Blade::render('<x-card href="/x" title="MÜMDER Genel Kurul Duyurusu" :image-src="$src" image-alt="mümder genel kurul duyurusu" />', ['src' => '/kapak.webp']);
    $other = Blade::render('<x-card href="/x" title="MÜMDER Genel Kurul Duyurusu" :image-src="$src" image-alt="Salonda toplanan mezunlar" />', ['src' => '/kapak.webp']);

    expect(Dom::count($same, '//article//img[not(@data-media-blur)][@alt=""]'))->toBe(1)
        ->and(Dom::count($other, '//article//img[not(@data-media-blur)][@alt="Salonda toplanan mezunlar"]'))->toBe(1);
});

it('sets the typographic headline one step bigger than the card with a picture', function (string $variant, string $titleClass) {
    $html = renderCard('variant="'.$variant.'" excerpt="Özet metni"');

    expect(Dom::count($html, '//article[@data-card="typographic"]//h3[contains(@class, "'.$titleClass.'")]'))->toBe(1)
        ->and(Dom::count($html, '//article[@data-card="typographic"]//p[contains(@class, "text-navy-line")]'))->toBe($variant === 'compact' ? 0 : 1);
})->with([['default', 'text-2xl'], ['feature', 'text-3xl'], ['compact', 'text-xl']]);

it('draws the focus ring navy on a light surface and white inside a dark one, and zooms with a native scale step', function () {
    $html = renderCard('image-src="/a.jpg"');

    expect($html)->toContain('has-focus-visible:outline-navy')
        ->and($html)->toContain('in-data-[surface=dark]:has-focus-visible:outline-white')
        ->and($html)->toContain('motion-safe:group-hover:scale-103')
        ->and($html)->not->toContain('scale-[');
});
