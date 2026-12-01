<?php

use App\Models\Post;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Dom;

function newsLayoutHtml(int $count): string
{
    $posts = collect(range(1, $count))->map(fn (int $number) => Post::factory()->published()->create([
        'title' => "Dergi haberi {$number}",
        'published_at' => now()->subDays($number),
    ]));

    return Blade::render('<x-news-layout :posts="$posts" />', ['posts' => $posts]);
}

it('puts the first post in the feature card and the next three in cards of the one card type', function () {
    $html = newsLayoutHtml(5);

    expect(Dom::count($html, '//article'))->toBe(4)
        ->and(Dom::count($html, '//article[@data-variant="feature"]'))->toBe(1)
        ->and(Dom::count($html, '//article[@data-variant="default"]'))->toBe(3)
        ->and(Dom::texts($html, '//article[@data-variant="feature"]//h3'))->toBe(['Dergi haberi 1'])
        ->and(Dom::texts($html, '//article[@data-variant="default"]//h3'))->toBe(['Dergi haberi 2', 'Dergi haberi 3', 'Dergi haberi 4'])
        ->and($html)->not->toContain('Dergi haberi 5');
});

it('puts the feature card on top and three cards in a grid below it from desktop width', function () {
    $html = newsLayoutHtml(4);

    expect(Dom::count($html, '//*[@data-news-layout]/*[@data-news-feature]/article[@data-variant="feature"]'))->toBe(1)
        ->and(Dom::count($html, '//*[@data-news-list][contains(@class, "md:grid-cols-2")][contains(@class, "lg:grid-cols-3")]'))->toBe(1);
});

it('takes a limit and a column count for a narrow column', function () {
    $posts = collect(range(1, 5))->map(fn (int $number) => Post::factory()->published()->create(['title' => "Dar haber {$number}", 'published_at' => now()->subDays($number)]));
    $html = Blade::render('<x-news-layout :posts="$posts" :limit="3" :columns="2" />', ['posts' => $posts]);

    expect(Dom::count($html, '//article'))->toBe(3)
        ->and(Dom::count($html, '//*[@data-news-list][contains(@class, "md:grid-cols-2")]'))->toBe(1)
        ->and($html)->not->toContain('lg:grid-cols-3');
});

it('renders well with a single post', function () {
    $html = newsLayoutHtml(1);

    expect(Dom::count($html, '//article'))->toBe(1)
        ->and(Dom::count($html, '//article[@data-variant="feature"]'))->toBe(1)
        ->and(Dom::count($html, '//*[@data-news-list]'))->toBe(0);
});

it('renders well with two and three posts', function (int $count) {
    $html = newsLayoutHtml($count);

    expect(Dom::count($html, '//article'))->toBe($count)
        ->and(Dom::count($html, '//article[@data-variant="default"]'))->toBe($count - 1)
        ->and(Dom::count($html, '//*[@data-news-list]//li'))->toBe($count - 1);
})->with([2, 3]);

it('prints nothing without posts', function () {
    expect(trim(Blade::render('<x-news-layout :posts="[]" />')))->toBe('');
});

it('shows typographic cards for posts without a cover', function () {
    $html = newsLayoutHtml(4);

    expect(Dom::count($html, '//article[@data-card="typographic"]'))->toBe(4)
        ->and(Dom::count($html, '//article//img'))->toBe(0);
});

it('links every card to the news page of the post', function () {
    $post = Post::factory()->published()->create(['title' => 'Bağlantılı haber']);
    $html = Blade::render('<x-news-layout :posts="[$post]" />', ['post' => $post]);

    expect(Dom::count($html, '//article//a[@href="/medya/haberler/'.$post->slug.'"]'))->toBe(1);
});

it('prints the cover URL and srcset from the model and drops a cover alt that repeats the title', function () {
    Storage::fake('public');
    config(['media-library.queue_conversions_by_default' => false]);

    $posts = collect(range(1, 4))->map(function (int $number) {
        $post = Post::factory()->published()->create([
            'title' => "Kapaklı haber {$number}",
            'published_at' => now()->subDays($number),
            'cover_alt' => $number === 2 ? 'Salonda toplanan mezunlar' : "Kapaklı haber {$number}",
        ]);
        $path = sys_get_temp_dir().'/news-'.uniqid().'.png';
        imagepng(imagecreatetruecolor(1600, 900), $path);
        $post->addMedia($path)->toMediaCollection('cover');
        @unlink($path);

        return $post->fresh();
    });

    $html = Blade::render('<x-news-layout :posts="$posts" />', ['posts' => $posts]);

    expect(Dom::count($html, '//article'))->toBe(4)
        ->and(Dom::count($html, '//article[@data-card="typographic"]'))->toBe(0)
        ->and(Dom::count($html, '//article//img[not(@data-media-blur)]'))->toBe(4)
        // The feature card carries the 1440 URL and the model's srcset; the other cards the 960 conversion and the srcset.
        ->and(Dom::count($html, '//article[@data-variant="feature"]//img[not(@data-media-blur)][@src="'.$posts[0]->coverUrl('1440').'"][@srcset="'.$posts[0]->coverSrcset().'"]'))->toBe(1)
        ->and(Dom::count($html, '//article[@data-variant="default"]//img[not(@data-media-blur)][@src="'.$posts[1]->coverUrl('960').'"][@srcset="'.$posts[1]->coverSrcset().'"]'))->toBe(1)
        // Alt equal to the title: empty. A real description: printed.
        ->and(Dom::count($html, '//article[@data-variant="feature"]//img[not(@data-media-blur)][@alt=""]'))->toBe(1)
        ->and(Dom::count($html, '//article[@data-variant="default"]//img[not(@data-media-blur)][@alt="Salonda toplanan mezunlar"]'))->toBe(1);
});
