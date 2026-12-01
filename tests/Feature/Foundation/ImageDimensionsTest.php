<?php

use App\Models\Event;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Models\Post;
use App\Settings\HomepageSettings;
use App\Support\HomeContent;
use App\Support\MediaDimensions;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

beforeEach(function () {
    Storage::fake('public');
    config(['media-library.queue_conversions_by_default' => false]);
});

function dimensionsMedia(HasMedia $model, string $collection, int $width, int $height, bool $withoutDimensions = false): Media
{
    $path = sys_get_temp_dir().'/dimensions-'.uniqid().'.png';
    imagepng(imagecreatetruecolor($width, $height), $path);

    $media = $model->addMedia($path)->toMediaCollection($collection);
    @unlink($path);

    if ($withoutDimensions) {
        $media->forgetCustomProperty('width');
        $media->forgetCustomProperty('height');
        $media->save();
        $model->unsetRelation('media');
    }

    return $media;
}

it('reads the ratio and tells posters from photos', function (int $width, int $height, float $ratio, bool $poster) {
    $item = GalleryItem::factory()->create();
    dimensionsMedia($item, 'image', $width, $height);

    expect($item->imageRatio('image'))->toEqualWithDelta($ratio, 0.0001)
        ->and($item->imageIsPoster('image'))->toBe($poster);
})->with([
    'landscape photo' => [1200, 800, 1.5, false],
    'portrait poster' => [800, 1000, 0.8, true],
    'square' => [1000, 1000, 1.0, true],
    'just above the limit' => [1210, 1000, 1.21, false],
    '16:9 photo' => [1600, 900, 1.7778, false],
    'wide photo below the banner limit' => [1900, 1000, 1.9, false],
    'banner at the limit' => [2000, 1000, 2.0, true],
    'very wide banner' => [3000, 1000, 3.0, true],
]);

it('has no ratio and no poster without media', function () {
    $item = GalleryItem::factory()->create();

    expect($item->imageRatio('image'))->toBeNull()
        ->and($item->imageIsPoster('image'))->toBeFalse()
        ->and(GalleryItem::POSTER_MAX_RATIO)->toBe(1.2)
        ->and(GalleryItem::WIDE_MIN_RATIO)->toBe(2.0);
});

it('measures a media without stored size once and saves it', function () {
    $item = GalleryItem::factory()->create();
    $media = dimensionsMedia($item, 'image', 600, 900, withoutDimensions: true);

    expect(MediaDimensions::stored($media->fresh()))->toBeNull()
        ->and($item->imageRatio('image'))->toEqualWithDelta(600 / 900, 0.0001)
        ->and($media->fresh()->getCustomProperty('width'))->toBe(600)
        ->and($media->fresh()->getCustomProperty('height'))->toBe(900);

    // The second call is answered from the saved size: the file is no longer needed.
    unlink($media->getPath());
    $item->unsetRelation('media');

    expect($item->imageRatio('image'))->toEqualWithDelta(600 / 900, 0.0001);
});

it('falls back to a generated conversion when the original is missing', function () {
    $item = GalleryItem::factory()->create();
    $media = dimensionsMedia($item, 'image', 1600, 900, withoutDimensions: true);
    unlink($media->getPath());

    expect($item->fresh()->imageRatio('image'))->toEqualWithDelta(1600 / 900, 0.01);
});

it('has no ratio when the file cannot be measured', function () {
    $item = GalleryItem::factory()->create();
    $media = dimensionsMedia($item, 'image', 100, 100, withoutDimensions: true);
    file_put_contents($media->getPath(), 'not an image');
    foreach (array_keys($media->generated_conversions ?? []) as $conversion) {
        @unlink($media->getPath((string) $conversion));
    }

    expect($item->fresh()->imageRatio('image'))->toBeNull()
        ->and($item->fresh()->imageIsPoster('image'))->toBeFalse();
});

it('stores the size when a media is added', function () {
    $item = GalleryItem::factory()->create();
    $media = dimensionsMedia($item, 'image', 1200, 800);

    expect($media->fresh()->getCustomProperty('width'))->toBe(1200)
        ->and($media->fresh()->getCustomProperty('height'))->toBe(800);
});

it('exposes the cover ratio of a cover model and of a gallery', function () {
    $post = Post::factory()->create();
    expect($post->coverRatio())->toBeNull()->and($post->coverIsPoster())->toBeFalse();

    dimensionsMedia($post, 'cover', 800, 1000);
    $post->unsetRelation('media');
    expect($post->coverRatio())->toEqualWithDelta(0.8, 0.0001)->and($post->coverIsPoster())->toBeTrue();

    $gallery = Gallery::factory()->create();
    expect($gallery->coverRatio())->toBeNull()->and($gallery->coverIsPoster())->toBeFalse();

    dimensionsMedia(GalleryItem::factory()->create(['gallery_id' => $gallery->id, 'sort_order' => 1]), 'image', 1200, 800);
    expect($gallery->fresh()->coverRatio())->toEqualWithDelta(1.5, 0.0001)->and($gallery->fresh()->coverIsPoster())->toBeFalse();
});

it('measures only the missing sizes with the command and is repeatable', function () {
    $missing = dimensionsMedia(GalleryItem::factory()->create(), 'image', 800, 1000, withoutDimensions: true);
    $known = dimensionsMedia(GalleryItem::factory()->create(), 'image', 1200, 800);

    $this->artisan('mumder:media-dimensions')
        ->expectsOutputToContain('1 görsel ölçüldü, 0 görsel ölçülemedi, 1 görsel zaten kayıtlıydı.')
        ->assertSuccessful();

    expect($missing->fresh()->getCustomProperty('width'))->toBe(800)
        ->and($missing->fresh()->getCustomProperty('height'))->toBe(1000);

    $this->artisan('mumder:media-dimensions')
        ->expectsOutputToContain('0 görsel ölçüldü, 0 görsel ölçülemedi, 2 görsel zaten kayıtlıydı.')
        ->assertSuccessful();

    // Tamper with a stored size: only --force measures it again.
    $known->setCustomProperty('width', 5)->save();
    $this->artisan('mumder:media-dimensions')->assertSuccessful();
    expect($known->fresh()->getCustomProperty('width'))->toBe(5);

    $this->artisan('mumder:media-dimensions', ['--force' => true])
        ->expectsOutputToContain('2 görsel ölçüldü')
        ->assertSuccessful();
    expect($known->fresh()->getCustomProperty('width'))->toBe(1200);
});

it('counts unmeasurable images in the command summary', function () {
    $media = dimensionsMedia(GalleryItem::factory()->create(), 'image', 50, 50, withoutDimensions: true);
    file_put_contents($media->getPath(), 'broken');
    foreach (array_keys($media->generated_conversions ?? []) as $conversion) {
        @unlink($media->getPath((string) $conversion));
    }

    $this->artisan('mumder:media-dimensions')
        ->expectsOutputToContain('0 görsel ölçüldü, 1 görsel ölçülemedi')
        ->assertSuccessful();
});

it('adds the ratio keys to the home page events and gallery photos', function () {
    $homepage = new HomeContent(app(HomepageSettings::class));

    $event = Event::factory()->published()->create(['starts_at' => now()->addWeek()]);
    dimensionsMedia($event, 'cover', 800, 1000);
    $gallery = Gallery::factory()->published()->create(['published_at' => now()->subDay()]);
    dimensionsMedia(GalleryItem::factory()->create(['gallery_id' => $gallery->id, 'sort_order' => 1]), 'image', 1200, 800);

    $events = $homepage->events();
    $photos = $homepage->galleryPhotos();

    expect($events[0])->toHaveKeys(['title', 'url', 'imageUrl', 'imageSrcset', 'imageAlt', 'upcoming', 'imageRatio', 'imagePoster'])
        ->and($events[0]['imageRatio'])->toEqualWithDelta(0.8, 0.0001)
        ->and($events[0]['imagePoster'])->toBeTrue()
        ->and($photos[0])->toHaveKeys(['url', 'srcset', 'alt', 'galleryTitle', 'galleryUrl', 'ratio', 'poster'])
        ->and($photos[0]['ratio'])->toEqualWithDelta(1.5, 0.0001)
        ->and($photos[0]['poster'])->toBeFalse();
});

it('does not break an upload when the size cannot be written', function () {
    // The listener swallows failures: an unreadable (non-image) file only leaves the size empty.
    $item = GalleryItem::factory()->create();
    $path = sys_get_temp_dir().'/dimensions-'.uniqid().'.txt';
    file_put_contents($path, 'plain text');

    $media = $item->addMedia($path)->toMediaCollection('image');

    expect($media->exists)->toBeTrue()
        ->and(MediaDimensions::stored($media->fresh()))->toBeNull();
});
