<?php

use App\Models\Gallery;
use App\Models\GalleryItem;
use Illuminate\Support\Facades\DB;

function publicGalleryTestImage(GalleryItem $item): void
{
    $path = sys_get_temp_dir().'/gallery-'.uniqid().'.png';
    $image = imagecreatetruecolor(32, 24);
    imagepng($image, $path);
    imagedestroy($image);
    $item->addMedia($path)->toMediaCollection('image');
}

it('lists published albums newest first with their photo counts and 12 per page', function () {
    foreach (range(1, 13) as $i) {
        $gallery = Gallery::factory()->published()->create(['title' => "Albüm {$i}", 'published_at' => now()->subDays(20 - $i)]);
        GalleryItem::factory()->count($i === 13 ? 3 : 1)->create(['gallery_id' => $gallery->id]);
    }

    $first = $this->get('/medya/galeri')->assertOk()->viewData('galleries');
    $second = $this->get('/medya/galeri?page=2')->assertOk()->viewData('galleries');

    expect($first)->toHaveCount(12)
        ->and($first->first()->title)->toBe('Albüm 13')
        ->and($first->first()->items_count)->toBe(3)
        ->and($second->pluck('title')->all())->toBe(['Albüm 1']);
});

it('leaves out drafts, scheduled and deleted albums', function () {
    Gallery::factory()->published()->create(['title' => 'Yayında']);
    Gallery::factory()->create(['title' => 'Taslak']);
    Gallery::factory()->scheduled()->create(['title' => 'Zamanlanmış']);
    Gallery::factory()->published()->create(['title' => 'Silinmiş'])->delete();

    expect($this->get('/medya/galeri')->viewData('galleries')->pluck('title')->all())->toBe(['Yayında']);
});

it('shows an album with its photos in order with alt text and caption', function () {
    $gallery = Gallery::factory()->published()->create(['title' => 'Mezuniyet Töreni']);
    $second = GalleryItem::factory()->create(['gallery_id' => $gallery->id, 'sort_order' => 2, 'alt' => 'İkinci kare', 'caption' => 'Alt yazı']);
    $first = GalleryItem::factory()->create(['gallery_id' => $gallery->id, 'sort_order' => 1, 'alt' => 'Birinci kare', 'caption' => null]);
    publicGalleryTestImage($second);
    publicGalleryTestImage($first);

    $response = $this->get($gallery->url())->assertOk()
        ->assertSee('<title>Mezuniyet Töreni | MÜMDER</title>', false);

    $photos = $response->viewData('photos');

    expect(substr_count($response->getContent(), '<h1'))->toBe(1)
        ->and(array_column($photos, 'alt'))->toBe(['Birinci kare', 'İkinci kare'])
        ->and(array_column($photos, 'caption'))->toBe([null, 'Alt yazı'])
        ->and($photos[0])->toHaveKeys(['url', 'srcset', 'alt', 'caption'])
        ->and($photos[0]['url'])->toBeString();
});

it('answers 200 with an empty state for an album without photos', function () {
    $gallery = Gallery::factory()->published()->create();

    $this->get($gallery->url())->assertOk()->assertSee('henüz fotoğraf yok');
});

it('answers 404 for a draft, scheduled, deleted or unknown album', function () {
    $draft = Gallery::factory()->create();
    $scheduled = Gallery::factory()->scheduled()->create();
    $deleted = Gallery::factory()->published()->create();
    $deleted->delete();

    foreach ([$draft, $scheduled, $deleted] as $gallery) {
        $this->get('/medya/galeri/'.$gallery->slug)->assertNotFound();
    }

    $this->get('/medya/galeri/yok')->assertNotFound();
});

it('matches Gallery::url() with the named route', function () {
    $gallery = Gallery::factory()->published()->create(['title' => 'Bir Albüm']);

    expect($gallery->url())->toBe('/medya/galeri/bir-album')
        ->and(route('galeri.index', absolute: false))->toBe('/medya/galeri');
});

it('loads the covers of the album list without a query per album', function () {
    $this->get('/medya/galeri')->assertOk(); // warms the settings cache, which costs queries on the first request only

    $queries = function (int $galleries): int {
        Gallery::query()->forceDelete();

        foreach (range(1, $galleries) as $i) {
            $gallery = Gallery::factory()->published()->create(['published_at' => now()->subDays($i)]);

            foreach ([2, 1, 3] as $order) {
                publicGalleryTestImage(GalleryItem::factory()->create(['gallery_id' => $gallery->id, 'sort_order' => $order]));
            }
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/medya/galeri')->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    expect($queries(2))->toBe($queries(8));
});

it('takes the album cover from the first item by order and loads only that one', function () {
    $gallery = Gallery::factory()->published()->create();
    $second = GalleryItem::factory()->create(['gallery_id' => $gallery->id, 'sort_order' => 2]);
    $first = GalleryItem::factory()->create(['gallery_id' => $gallery->id, 'sort_order' => 1]);
    publicGalleryTestImage($second);
    publicGalleryTestImage($first);

    $loaded = $this->get('/medya/galeri')->viewData('galleries')->first();

    expect($loaded->relationLoaded('items'))->toBeFalse()
        ->and($loaded->coverItem->id)->toBe($first->id)
        ->and($loaded->coverUrl())->toBe($first->imageUrl());
});
