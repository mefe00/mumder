<?php

use App\Models\Board;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Settings\SeoSettings;
use Illuminate\Support\Facades\Storage;

function galleryItemImage(GalleryItem $item): void
{
    $path = sys_get_temp_dir().'/item-'.uniqid().'.png';
    imagepng(imagecreatetruecolor(100, 100), $path);

    $item->addMedia($path)->toMediaCollection('image');
}

it('never stores scripts in a board description', function () {
    $board = Board::factory()->create(['description' => '<p>Merhaba</p><script>alert(1)</script><img src=x onerror=alert(1)>']);

    expect($board->fresh()->description)->toBe('<p>Merhaba</p>');
});

it('deletes the item media files when a gallery is permanently deleted', function () {
    Storage::fake('public');
    Storage::fake('local');

    $gallery = Gallery::factory()->create();
    $item = GalleryItem::factory()->for($gallery)->create();
    galleryItemImage($item);

    $media = $item->getFirstMedia('image');
    $path = $media->getPathRelativeToRoot();
    Storage::disk('public')->assertExists($path);

    $gallery->delete();
    Storage::disk('public')->assertExists($path);

    $gallery->forceDelete();

    Storage::disk('public')->assertMissing($path);
    expect(GalleryItem::query()->count())->toBe(0)
        ->and($media->newQuery()->whereKey($media->getKey())->exists())->toBeFalse();
});

it('keeps item media when a gallery is only trashed', function () {
    Storage::fake('public');
    Storage::fake('local');

    $gallery = Gallery::factory()->create();
    $item = GalleryItem::factory()->for($gallery)->create();
    galleryItemImage($item);
    $path = $item->getFirstMedia('image')->getPathRelativeToRoot();

    $gallery->delete();

    Storage::disk('public')->assertExists($path);
    expect($gallery->items()->count())->toBe(1);
});

it('shares a gallery through its own og_image, else its first item original, else the settings default', function () {
    Storage::fake('public');
    Storage::fake('local');

    $gallery = Gallery::factory()->create();
    expect($gallery->ogImageUrl())->toBeNull();

    $second = GalleryItem::factory()->for($gallery)->create(['sort_order' => 2]);
    $first = GalleryItem::factory()->for($gallery)->create(['sort_order' => 1]);
    galleryItemImage($second);
    galleryItemImage($first);

    $original = $first->fresh()->getFirstMediaUrl('image');

    expect($gallery->fresh()->ogImageUrl())->toBe($original)
        ->and($gallery->fresh()->ogImageUrl())->not->toContain('conversions/');

    $path = sys_get_temp_dir().'/og-'.uniqid().'.png';
    imagepng(imagecreatetruecolor(1200, 630), $path);
    $own = $gallery->addMedia($path)->toMediaCollection('og_image');

    expect($gallery->fresh()->ogImageUrl())->toBe($own->getUrl());
});

it('falls back to the settings default for a gallery without images', function () {
    Storage::fake('public');
    Storage::disk('public')->put('settings/varsayilan.png', 'x');

    $settings = app(SeoSettings::class);
    $settings->default_og_image_path = 'settings/varsayilan.png';
    $settings->save();

    expect(Gallery::factory()->create()->ogImageUrl())->toBe(Storage::disk('public')->url('settings/varsayilan.png'));
});
