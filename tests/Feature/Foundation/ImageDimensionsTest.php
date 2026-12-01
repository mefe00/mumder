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
use Tests\Support\Dom;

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

function truncatedFile(bool $truncated, int $width = 400, int $height = 300, string $format = 'png'): string
{
    $image = imagecreatetruecolor($width, $height);

    // A photo-like picture: every row differs from the next one.
    for ($y = 0; $y < $height; $y++) {
        imagefilledrectangle($image, 0, $y, $width, $y, imagecolorallocate($image, ($y * 7) % 256, ($y * 3 + 40) % 256, 200 - ($y % 90)));
        imageline($image, $y % $width, $y, ($y * 5) % $width, $y, imagecolorallocate($image, 250, 20, ($y * 11) % 256));
    }

    if ($truncated) {
        imagefilledrectangle($image, 0, intdiv($height, 2), $width, $height, imagecolorallocate($image, 128, 128, 128));
    }

    $path = sys_get_temp_dir().'/truncated-'.uniqid().'.'.$format;
    match ($format) {
        'jpg' => imagejpeg($image, $path, 90),
        'webp' => imagewebp($image, $path, 90),
        default => imagepng($image, $path),
    };
    imagedestroy($image);

    return $path;
}

it('detects a flat grey lower part as a truncated image', function (bool $truncated, string $format) {
    $path = truncatedFile($truncated, format: $format);

    expect(MediaDimensions::detectTruncated($path))->toBe($truncated);
    @unlink($path);
})->with([
    'png cut off' => [true, 'png'],
    'jpeg cut off' => [true, 'jpg'],
    'webp cut off' => [true, 'webp'],
    'png intact' => [false, 'png'],
    'jpeg intact' => [false, 'jpg'],
    'webp intact' => [false, 'webp'],
]);

it('ignores a short grey band and a coloured flat band', function () {
    // 2% of the height in grey is not enough; a flat band that is not grey is not a cut-off upload either.
    $short = imagecreatetruecolor(400, 300);
    imagefilledrectangle($short, 0, 0, 400, 293, imagecolorallocate($short, 200, 30, 30));
    imagefilledrectangle($short, 0, 294, 400, 300, imagecolorallocate($short, 128, 128, 128));
    $coloured = imagecreatetruecolor(400, 300);
    imagefilledrectangle($coloured, 0, 150, 400, 300, imagecolorallocate($coloured, 20, 90, 200));

    $paths = [];
    foreach ([$short, $coloured] as $image) {
        $paths[] = $path = sys_get_temp_dir().'/truncated-'.uniqid().'.png';
        imagepng($image, $path);
    }

    expect(MediaDimensions::detectTruncated($paths[0]))->toBeFalse()
        ->and(MediaDimensions::detectTruncated($paths[1]))->toBeFalse()
        ->and(MediaDimensions::detectTruncated('/nonexistent.png'))->toBeNull();
    array_map('unlink', $paths);
});

it('stores the truncation flag with the size and exposes it on the model', function () {
    $item = GalleryItem::factory()->create();
    $good = GalleryItem::factory()->create();
    $bad = $item->addMedia(truncatedFile(true))->toMediaCollection('image');
    $good->addMedia(truncatedFile(false))->toMediaCollection('image');

    expect($bad->fresh()->getCustomProperty('truncated'))->toBeTrue()
        ->and($item->fresh()->imageIsTruncated('image'))->toBeTrue()
        ->and($good->fresh()->imageIsTruncated('image'))->toBeFalse()
        ->and(GalleryItem::factory()->create()->imageIsTruncated('image'))->toBeFalse();
});

it('fills a missing truncation flag when the model is asked', function () {
    $item = GalleryItem::factory()->create();
    $media = $item->addMedia(truncatedFile(true))->toMediaCollection('image');
    $media->forgetCustomProperty('truncated')->save();

    expect(MediaDimensions::storedTruncated($media->fresh()))->toBeNull()
        ->and($item->fresh()->imageIsTruncated('image'))->toBeTrue()
        ->and(MediaDimensions::storedTruncated($media->fresh()))->toBeTrue();
});

it('completes a missing truncation flag with the command and lists the broken images', function () {
    $gallery = Gallery::factory()->create(['title' => 'Yarım galeri']);
    $bad = GalleryItem::factory()->create(['gallery_id' => $gallery->id]);
    $badMedia = $bad->addMedia(truncatedFile(true))->toMediaCollection('image');
    $goodMedia = GalleryItem::factory()->create()->addMedia(truncatedFile(false))->toMediaCollection('image');
    $post = Post::factory()->create(['title' => 'Bozuk kapaklı haber']);
    $postMedia = $post->addMedia(truncatedFile(true))->toMediaCollection('cover');

    // Sizes are known, only the flag is missing (the state of images measured before the flag existed).
    foreach ([$badMedia, $goodMedia, $postMedia] as $media) {
        $media->forgetCustomProperty('truncated')->save();
    }

    $this->artisan('mumder:media-dimensions')
        ->expectsOutputToContain('0 görsel ölçüldü, 0 görsel ölçülemedi, 0 görsel zaten kayıtlıydı.')
        ->expectsOutputToContain('3 görselin bozukluk bayrağı tamamlandı.')
        ->expectsOutputToContain('2 bozuk (yarım kalmış) görsel bulundu.')
        ->expectsOutputToContain('GalleryItem: Yarım galeri / öğe #'.$bad->id)
        ->expectsOutputToContain('Post: Bozuk kapaklı haber')
        ->assertSuccessful();

    expect($badMedia->fresh()->getCustomProperty('truncated'))->toBeTrue()
        ->and($goodMedia->fresh()->getCustomProperty('truncated'))->toBeFalse();

    $this->artisan('mumder:media-dimensions')
        ->expectsOutputToContain('0 görsel ölçüldü, 0 görsel ölçülemedi, 3 görsel zaten kayıtlıydı.')
        ->expectsOutputToContain('2 bozuk (yarım kalmış) görsel bulundu.')
        ->assertSuccessful();
});

it('reports an unknown shape as null and a known one as a boolean', function () {
    $post = Post::factory()->create();
    expect($post->coverPoster())->toBeNull()->and($post->imagePoster('cover'))->toBeNull();

    $media = dimensionsMedia($post, 'cover', 800, 1000, withoutDimensions: true);
    file_put_contents($media->getPath(), 'not an image');
    foreach (array_keys($media->generated_conversions ?? []) as $conversion) {
        @unlink($media->getPath((string) $conversion));
    }
    expect($post->fresh()->coverPoster())->toBeNull();

    $known = Post::factory()->create();
    dimensionsMedia($known, 'cover', 800, 1000);
    $photo = Post::factory()->create();
    dimensionsMedia($photo, 'cover', 1200, 800);

    expect($known->fresh()->coverPoster())->toBeTrue()
        ->and($photo->fresh()->coverPoster())->toBeFalse();

    $gallery = Gallery::factory()->create();
    expect($gallery->coverPoster())->toBeNull();
    dimensionsMedia(GalleryItem::factory()->create(['gallery_id' => $gallery->id, 'sort_order' => 1]), 'image', 800, 1000);
    expect($gallery->fresh()->coverPoster())->toBeTrue();
});

it('marks an unreadable file once and does not read it again', function () {
    $item = GalleryItem::factory()->create();
    $media = dimensionsMedia($item, 'image', 100, 100, withoutDimensions: true);
    file_put_contents($media->getPath(), 'not an image');
    foreach (array_keys($media->generated_conversions ?? []) as $conversion) {
        @unlink($media->getPath((string) $conversion));
    }

    expect($item->fresh()->imageRatio('image'))->toBeNull()
        ->and($media->fresh()->getCustomProperty('dimensions_failed'))->toBeTrue();

    // The file becomes readable, but the marker keeps requests from trying again.
    imagepng(imagecreatetruecolor(300, 200), $media->getPath());
    expect($item->fresh()->imageRatio('image'))->toBeNull()
        ->and($item->fresh()->imageIsTruncated('image'))->toBeFalse()
        ->and(MediaDimensions::stored($media->fresh()))->toBeNull();

    // The command skips the marked media without measuring it...
    $this->artisan('mumder:media-dimensions')
        ->expectsOutputToContain('0 görsel ölçüldü, 1 görsel ölçülemedi')
        ->assertSuccessful();
    expect($media->fresh()->getCustomProperty('width'))->toBeNull();

    // ...and --force tries it again, clearing the marker.
    $this->artisan('mumder:media-dimensions', ['--force' => true])
        ->expectsOutputToContain('1 görsel ölçüldü, 0 görsel ölçülemedi')
        ->assertSuccessful();
    expect($media->fresh()->getCustomProperty('width'))->toBe(300)
        ->and($media->fresh()->getCustomProperty('dimensions_failed'))->toBeNull();
});

it('writes only the custom properties and keeps the keys and columns edited meanwhile', function () {
    $item = GalleryItem::factory()->create();
    $media = dimensionsMedia($item, 'image', 400, 300, withoutDimensions: true);
    $stale = Media::query()->find($media->id);

    // Someone else edits the alt text and the name while the stale copy is being measured.
    Media::query()->whereKey($media->id)->update([
        'name' => 'Yeni ad',
        'custom_properties' => json_encode(['alt' => 'Yeni alt metni']),
    ]);

    expect(MediaDimensions::measureAndStore($stale))->toBeTrue();

    $fresh = $media->fresh();
    expect($fresh->getCustomProperty('alt'))->toBe('Yeni alt metni')
        ->and($fresh->name)->toBe('Yeni ad')
        ->and($fresh->getCustomProperty('width'))->toBe(400)
        ->and($fresh->getCustomProperty('height'))->toBe(300)
        ->and($fresh->getCustomProperty('truncated'))->toBeFalse()
        ->and($stale->getCustomProperty('alt'))->toBe('Yeni alt metni');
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

it('shows a cover that cannot be measured whole (contain) on the news list, not cropped', function () {
    $post = Post::factory()->published()->create();
    $media = dimensionsMedia($post, 'cover', 100, 100, withoutDimensions: true);
    file_put_contents($media->getPath(), 'not an image');
    foreach (array_keys($media->generated_conversions ?? []) as $conversion) {
        @unlink($media->getPath((string) $conversion));
    }

    expect($post->fresh()->coverPoster())->toBeNull();

    $html = $this->get('/medya/haberler')->assertOk()->getContent();

    expect(Dom::count($html, '//*[@data-card-media][not(@data-poster)]//img[@data-media-blur]'))->toBeGreaterThanOrEqual(1)
        ->and(Dom::count($html, '//*[@data-card-media]//img[contains(@class, "media-main")][contains(@class, "object-cover")]'))->toBe(0);
});
