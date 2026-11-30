<?php

use App\Models\Alumnus;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Models\PartnerInstitution;
use App\Models\Person;
use App\Models\Post;
use App\Settings\HomepageSettings;

function previewImage(object $model, string $collection): void
{
    $path = sys_get_temp_dir().'/yon-'.uniqid().'.png';
    $image = imagecreatetruecolor(64, 48);
    imagepng($image, $path);
    imagedestroy($image);
    $model->addMedia($path)->toMediaCollection($collection);
}

it('serves the four home page directions in local and testing', function (string $env, string $direction) {
    app()->detectEnvironment(fn () => $env);

    $this->get("/_onizleme/ana-sayfa/{$direction}")
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('<title>Yön '.strtoupper($direction), false);
})->with(['local', 'testing'])->with(['a', 'b', 'c', 'd']);

it('has no fifth direction', function (string $path) {
    $this->get($path)->assertNotFound();
})->with(['/_onizleme/ana-sayfa/e', '/_onizleme/ana-sayfa', '/_onizleme/ana-sayfa/a/b']);

it('is a 404 in production and staging', function (string $env, string $direction) {
    app()->detectEnvironment(fn () => $env);

    $this->get("/_onizleme/ana-sayfa/{$direction}")->assertNotFound();
})->with(['production', 'staging'])->with(['a', 'b', 'c', 'd']);

it('hands the home page variables, menus, settings and photo data to the view', function () {
    Post::factory()->published()->count(9)->create();

    $this->get('/_onizleme/ana-sayfa/a')->assertOk()->assertViewHas([
        'slides', 'latestPosts', 'stats', 'services', 'president', 'publicBenefitText', 'sections',
        'headerMenu', 'footerMenu', 'general', 'social', 'footer',
        'galleryPhotos', 'alumni', 'events', 'partners',
    ])->assertViewHas('latestPosts', fn ($posts) => $posts->count() === 4);
});

it('shows seven latest posts when the slider is off', function () {
    $homepage = app(HomepageSettings::class);
    $homepage->sections = [...$homepage->sections, 'slider' => false, 'latest_news' => true];
    $homepage->save();
    Post::factory()->published()->count(9)->create();

    $this->get('/_onizleme/ana-sayfa/b')->assertViewHas('latestPosts', fn ($posts) => $posts->count() === 7);
});

it('gives the photo rhythm data from published records only', function () {
    // Two galleries with two photos each: the round-robin takes one from each gallery first.
    $first = Gallery::factory()->published()->create(['title' => 'Birinci galeri', 'published_at' => now()->subDay()]);
    $second = Gallery::factory()->published()->create(['title' => 'İkinci galeri', 'published_at' => now()->subDays(2)]);
    $draft = Gallery::factory()->create(['title' => 'Taslak galeri']);

    foreach ([$first, $second, $draft] as $gallery) {
        foreach ([1, 2] as $order) {
            $item = GalleryItem::factory()->create(['gallery_id' => $gallery->id, 'alt' => 'Galeri fotoğrafı', 'sort_order' => $order]);
            previewImage($item, 'image');
        }
    }

    $withPhoto = Alumnus::factory()->create(['current_position' => 'Avukat']);
    $withPhoto->person->update(['name' => 'Fotoğraflı Mezun']);
    previewImage($withPhoto->person, 'photo');
    Alumnus::factory()->create(['person_id' => Person::factory()->create(['name' => 'Fotoğrafsız Mezun'])->id]);

    Event::factory()->published()->create(['title' => 'Yaklaşan etkinlik', 'starts_at' => now()->addWeek(), 'location' => 'Ankara']);
    Event::factory()->published()->create(['title' => 'Geçmiş etkinlik', 'starts_at' => now()->subWeek()]);
    Event::factory()->create(['title' => 'Taslak etkinlik', 'starts_at' => now()->addDays(2)]);

    PartnerInstitution::factory()->create(['name' => 'Kurum', 'url' => 'https://example.com']);
    PartnerInstitution::factory()->create(['name' => 'Süresi dolmuş', 'valid_until' => now()->subDay()]);

    $view = $this->get('/_onizleme/ana-sayfa/c')->assertOk()->viewData('galleryPhotos');

    expect($view)->toHaveCount(4)
        ->and(array_column($view, 'galleryTitle'))->toBe(['Birinci galeri', 'İkinci galeri', 'Birinci galeri', 'İkinci galeri'])
        ->and($view[0])->toHaveKeys(['url', 'srcset', 'alt', 'galleryTitle', 'galleryUrl'])
        ->and($view[0]['alt'])->toBe('Galeri fotoğrafı')
        ->and($view[0]['galleryUrl'])->toBeNull();

    $response = $this->get('/_onizleme/ana-sayfa/c');

    expect($response->viewData('alumni'))->toHaveCount(1)
        ->and($response->viewData('alumni')[0])->toMatchArray(['name' => 'Fotoğraflı Mezun', 'title' => 'Avukat'])
        ->and(array_column($response->viewData('events'), 'title'))->toBe(['Yaklaşan etkinlik'])
        ->and($response->viewData('events')[0]['upcoming'])->toBeTrue()
        ->and(array_column($response->viewData('partners'), 'name'))->toBe(['Kurum']);
});

it('falls back to the latest past events when none is upcoming', function () {
    foreach ([1, 2, 3, 4] as $weeks) {
        Event::factory()->published()->create(['title' => "Geçmiş {$weeks}", 'starts_at' => now()->subWeeks($weeks)]);
    }

    $events = $this->get('/_onizleme/ana-sayfa/a')->viewData('events');

    expect(array_column($events, 'title'))->toBe(['Geçmiş 1', 'Geçmiş 2', 'Geçmiş 3'])
        ->and($events[0]['upcoming'])->toBeFalse();
});
