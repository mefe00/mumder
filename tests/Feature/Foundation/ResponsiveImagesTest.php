<?php

use App\Models\GalleryItem;
use App\Models\PartnerInstitution;
use App\Models\Person;
use App\Models\Service;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\Fixtures\Article;

function responsiveTestImage(): string
{
    $path = sys_get_temp_dir().'/responsive-'.uniqid().'.png';
    imagepng(imagecreatetruecolor(1600, 900), $path);

    return $path;
}

function attachResponsiveImage(HasMedia $model, string $collection): Media
{
    $path = responsiveTestImage();
    $media = $model->addMedia($path)->toMediaCollection($collection);
    @unlink($path);

    return $media;
}

it('uses the WebP conversion url and lists every generated width in the srcset', function () {
    Storage::fake('public');
    config(['media-library.queue_conversions_by_default' => false]);

    $service = Service::factory()->create();
    $media = attachResponsiveImage($service, 'image');
    $name = pathinfo($media->file_name, PATHINFO_FILENAME);

    expect($service->imageUrl())->toEndWith("conversions/{$name}-960.webp")
        ->and($service->imageUrl('1440'))->toEndWith("{$name}-1440.webp")
        ->and($service->responsiveImageUrl('image', '480'))->toEndWith("{$name}-480.webp")
        ->and($service->responsiveSrcset('image'))->toBe(implode(', ', [
            $media->getUrl('480').' 480w',
            $media->getUrl('960').' 960w',
            $media->getUrl('1440').' 1440w',
        ]));
});

it('falls back to the original and has no srcset while the conversions are not generated', function () {
    Storage::fake('public');
    Queue::fake();
    config(['media-library.queue_conversions_by_default' => true]);

    $service = Service::factory()->create();
    $media = attachResponsiveImage($service, 'image');
    $original = $media->getUrl();

    expect($media->fresh()->hasGeneratedConversion('960'))->toBeFalse()
        ->and($original)->not->toContain('conversions/')
        ->and($service->imageUrl())->toBe($original)
        ->and($service->imageUrl('1440'))->toBe($original)
        ->and($service->responsiveImageUrl('image'))->toBe($original)
        ->and($service->responsiveSrcset('image'))->toBeNull();
});

it('lists only the widths that are already generated', function () {
    Storage::fake('public');
    Queue::fake();
    config(['media-library.queue_conversions_by_default' => true]);

    $service = Service::factory()->create();
    $media = attachResponsiveImage($service, 'image');
    $media->markAsConversionGenerated('480');
    $media->markAsConversionGenerated('1440');

    $media = $media->fresh();

    expect($service->fresh()->responsiveSrcset('image'))->toBe(implode(', ', [
        $media->getUrl('480').' 480w',
        $media->getUrl('1440').' 1440w',
    ]))
        ->and($service->fresh()->imageUrl('960'))->toBe($media->getUrl());
});

it('has neither an url nor a srcset without media', function () {
    $service = Service::factory()->create();

    expect($service->responsiveImageUrl('image'))->toBeNull()
        ->and($service->responsiveSrcset('image'))->toBeNull()
        ->and($service->imageUrl())->toBeNull();
});

it('keeps the cover helpers on the shared implementation', function () {
    Storage::fake('public');
    config(['media-library.queue_conversions_by_default' => false]);

    $article = Article::create(['title' => 'Kapaklı']);
    $media = attachResponsiveImage($article, 'cover');

    expect($article->coverUrl())->toBe($article->responsiveImageUrl('cover'))
        ->and($article->coverUrl('1440'))->toBe($media->getUrl('1440'))
        ->and($article->coverSrcset())->toBe($article->responsiveSrcset('cover'))
        ->and($article->coverSrcset())->toContain('480w')
        ->and(Article::create(['title' => 'Boş'])->coverSrcset())->toBeNull();
});

it('registers the same 480/960/1440 Fit::Max WebP conversions on every image model', function (string $class, string $collection) {
    $model = new $class;
    $model->registerAllMediaConversions();

    $conversions = collect($model->mediaConversions)
        ->filter(fn ($conversion) => $conversion->shouldBePerformedOn($collection));

    expect($conversions->map->getName()->values()->all())->toBe(['480', '960', '1440'])
        ->and($conversions->every(fn ($conversion) => $conversion->shouldBeQueued()))->toBeTrue();

    foreach ($conversions as $conversion) {
        $manipulations = $conversion->getManipulations()->toArray();

        expect(json_encode($manipulations))->toContain('webp')->toContain(Fit::Max->value);
    }
})->with([
    'cover (HasCoverImage)' => [Article::class, 'cover'],
    'service image' => [Service::class, 'image'],
    'person photo' => [Person::class, 'photo'],
    'gallery item image' => [GalleryItem::class, 'image'],
    'partner logo' => [PartnerInstitution::class, 'logo'],
]);
