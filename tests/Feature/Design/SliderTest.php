<?php

use App\Models\Post;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Tests\Support\Dom;

/** @return list<array<string, mixed>> */
function slides(int $count, bool $covers = true): array
{
    return array_map(fn (int $number): array => [
        'href' => "/medya/haberler/haber-{$number}",
        'title' => "Haber başlığı {$number}",
        'date' => Carbon::parse('2026-11-29')->subDays($number),
        'excerpt' => "Özet {$number}",
        'imageSrc' => $covers ? "/kapak-{$number}.webp" : null,
        'imageSrcset' => $covers ? "/kapak-{$number}-480.webp 480w, /kapak-{$number}.webp 960w" : null,
        'imageAlt' => $covers ? "Kapak {$number}" : null,
    ], range(1, $count));
}

function renderSlider(int $count, bool $covers = true): string
{
    return Blade::render('<x-slider :slides="$slides" label="Öne çıkan haberler" />', ['slides' => slides($count, $covers)]);
}

it('has carousel semantics', function () {
    $html = renderSlider(3);

    expect(Dom::count($html, '//section[@aria-roledescription="carousel"][@aria-label="Öne çıkan haberler"]'))->toBe(1)
        ->and(Dom::count($html, '//*[@role="group"][@aria-roledescription="slide"]'))->toBe(3);

    foreach (['1 / 3', '2 / 3', '3 / 3'] as $label) {
        expect(Dom::count($html, '//*[@role="group"][@aria-roledescription="slide"][@aria-label="'.$label.'"]'))->toBe(1);
    }
});

it('has previous, next and pause controls', function () {
    $html = renderSlider(3);

    expect(Dom::count($html, '//button[@type="button"]'))->toBe(3)
        ->and(Dom::count($html, '//button[@aria-label="Önceki slayt"]'))->toBe(1)
        ->and(Dom::count($html, '//button[@aria-label="Sonraki slayt"]'))->toBe(1)
        ->and(Dom::count($html, '//button[@aria-label="Durdur"]'))->toBe(1)
        ->and(Dom::texts($html, '//button[@aria-label="Durdur"]'))->toBe(['Durdur']);
});

it('is driven by the slider component without inline expressions', function () {
    $html = renderSlider(2);

    expect(Dom::count($html, '//section[@x-data="slider"]'))->toBe(1)
        ->and(Dom::count($html, '//*[@aria-live="off"][@*[name()=":aria-live"]="live"]'))->toBe(1);
});

it('keeps every Alpine attribute to a property or method name', function () {
    preg_match_all('/\s(x-[\w:.-]+|@[\w:.-]+|:[\w-]+)="([^"]*)"/', renderSlider(3), $matches, PREG_SET_ORDER);

    expect($matches)->not->toBeEmpty();

    foreach ($matches as [, $attribute, $value]) {
        expect($value)->toMatch('/^[A-Za-z_][\w]*$/', "{$attribute}=\"{$value}\" is not a plain name");
    }
});

it('loads only the first image eagerly', function () {
    $html = renderSlider(3);

    expect(Dom::count($html, '//img'))->toBe(3)
        ->and(Dom::count($html, '//img[@fetchpriority="high"]'))->toBe(1)
        ->and(Dom::count($html, '//img[@loading="lazy"]'))->toBe(2)
        ->and(Dom::count($html, '(//img)[1][@fetchpriority="high"][@src="/kapak-1.webp"]'))->toBe(1);
});

it('shows the first slide and hides the others without JavaScript', function () {
    $html = renderSlider(3);

    expect(Dom::count($html, '//*[@role="group"][@hidden]'))->toBe(2)
        ->and(Dom::count($html, '//*[@role="group"][@aria-label="1 / 3"][@hidden]'))->toBe(0);
});

it('hides the controls until Alpine is ready, so a page without scripts has no dead buttons', function () {
    $html = renderSlider(3);

    expect(Dom::count($html, '//*[@x-cloak]//button'))->toBe(3);
});

it('hides controls for a single slide', function () {
    $html = renderSlider(1);

    expect(Dom::count($html, '//button'))->toBe(0)
        ->and(Dom::count($html, '//*[@role="group"][@aria-label="1 / 1"]'))->toBe(1)
        ->and(Dom::count($html, '//*[@x-data]'))->toBe(0);
});

it('renders nothing for no slides', function () {
    expect(trim(Blade::render('<x-slider :slides="[]" label="x" />')))->toBe('');
});

it('puts one link on each slide, in the heading', function () {
    $html = renderSlider(3);

    expect(Dom::count($html, '//*[@role="group"]//a'))->toBe(3)
        ->and(Dom::count($html, '//*[@role="group"]//h2/a[contains(@class, "after:inset-0")]'))->toBe(3)
        ->and(Dom::count($html, '//*[@role="group"][1]//time[@datetime="2026-11-28"]'))->toBe(1);
});

it('uses the 7/12 image and 5/12 panel with the 3xl headline when there is a cover', function () {
    $html = renderSlider(2);

    expect(Dom::count($html, '//*[@data-slide-media][contains(@class, "lg:col-span-7")][contains(@class, "aspect-16/10")][contains(@class, "lg:min-h-110")]'))->toBe(2)
        ->and(Dom::count($html, '//*[@data-slide-panel][contains(@class, "lg:col-span-5")][contains(@class, "bg-navy-tint")]'))->toBe(2)
        ->and(Dom::count($html, '//h2[contains(@class, "text-3xl")]'))->toBe(2);
});

it('gives a slide without a cover a full-width panel and a 4xl headline', function () {
    $html = renderSlider(2, covers: false);

    expect(Dom::count($html, '//img'))->toBe(0)
        ->and(Dom::count($html, '//*[@data-slide-media]'))->toBe(0)
        ->and(Dom::count($html, '//*[@data-slide-panel][contains(@class, "lg:col-span-12")]'))->toBe(2)
        ->and(Dom::count($html, '//h2[contains(@class, "text-4xl")]'))->toBe(2);
});

it('drops the cover alt when it only repeats the slide title, and keeps a real description', function () {
    $slides = slides(2);
    $slides[0]['imageAlt'] = 'haber başlığı 1';
    $slides[1]['imageAlt'] = 'Salonda toplanan mezunlar';

    $html = Blade::render('<x-slider :slides="$slides" label="x" />', ['slides' => $slides]);

    expect(Dom::count($html, '(//img)[1][@alt=""]'))->toBe(1)
        ->and(Dom::count($html, '(//img)[2][@alt="Salonda toplanan mezunlar"]'))->toBe(1);
});

it('uses real posts in the showcase', function () {
    $this->withoutVite();

    $first = Post::factory()->published()->create(['title' => 'Kayan alanda ilk haber', 'published_at' => now()->subDay()]);
    Post::factory()->published()->create(['title' => 'Kayan alanda ikinci haber', 'published_at' => now()->subDays(2)]);

    $html = $this->get('/_onizleme/bilesenler')->assertOk()->getContent();

    expect(Dom::count($html, '//section[@aria-roledescription="carousel"]'))->toBeGreaterThanOrEqual(1)
        ->and(Dom::count($html, '(//section[@aria-roledescription="carousel"])[1]//a[@href="/medya/haberler/'.$first->slug.'"]'))->toBe(1)
        ->and(Dom::texts($html, '(//section[@aria-roledescription="carousel"])[1]//*[@role="group"][1]//a'))->toBe(['Kayan alanda ilk haber']);
});

it('has the slider script with the reduced motion guard, the 7 second delay and no timer before the guard', function () {
    $script = (string) file_get_contents(resource_path('js/components/slider.js'));

    expect($script)->toContain("Alpine.data('slider'")
        ->and($script)->toContain("matchMedia('(prefers-reduced-motion: reduce)')")
        ->and($script)->toContain('7000')
        ->and($script)->not->toMatch('/setInterval/')
        ->and($script)->toContain("removeEventListener('change'")
        ->and($script)->toContain('focusWasInside')
        ->and($script)->toMatch('/schedule\(\)\s*\{\s*clearTimeout\(this\.timer\);\s*if \(this\.reducedMotion/s');
});

it('draws the focus ring navy on a light surface and white inside a dark one, and zooms with a native scale step', function () {
    $html = renderSlider(2);

    expect($html)->toContain('has-focus-visible:outline-navy')
        ->and($html)->toContain('in-data-[surface=dark]:has-focus-visible:outline-white')
        ->and($html)->toContain('motion-safe:group-hover:scale-103')
        ->and($html)->not->toContain('scale-[');
});
