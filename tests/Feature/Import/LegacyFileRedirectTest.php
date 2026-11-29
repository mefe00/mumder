<?php

use App\Models\Gallery;
use App\Models\Person;
use App\Models\Post;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

function tinyPng(): string
{
    $image = imagecreatetruecolor(2, 2);
    ob_start();
    imagepng($image);

    return (string) ob_get_clean();
}

function mediaWithLegacyPath(string $legacyPath): Media
{
    $person = Person::create(['name' => 'Deneme Kişi']);

    return $person->addMediaFromString(tinyPng())
        ->usingFileName('a.png')
        ->withCustomProperties(['legacy_path' => $legacyPath])
        ->toMediaCollection('photo');
}

/** @return list<string> */
function mediaQueries(callable $request): array
{
    $queries = [];
    DB::listen(function ($query) use (&$queries): void {
        if (str_contains($query->sql, 'media')) {
            $queries[] = $query->sql;
        }
    });

    $request();

    return $queries;
}

beforeEach(function () {
    Storage::fake('public');
});

it('sends an old image address with Turkish letters to the new media with 301', function () {
    $media = mediaWithLegacyPath('image/Kurumsal/İl-Temsilciligi/a.webp');

    $this->get('/image/Kurumsal/%C4%B0l-Temsilciligi/a.webp')
        ->assertStatus(301)
        ->assertRedirect($media->getUrl());
});

it('resolves /uploads/ paths too', function () {
    $media = mediaWithLegacyPath('uploads/uyeler/b.webp');

    $this->get('/uploads/uyeler/b.webp')->assertStatus(301)->assertRedirect($media->getUrl());
});

it('answers 404 for an unknown /uploads/ path', function () {
    $this->get('/uploads/yok.webp')->assertNotFound();
});

it('matches the path exactly, case included', function () {
    mediaWithLegacyPath('image/Kurumsal/a.webp');

    $this->get('/image/kurumsal/a.webp')->assertNotFound();
});

it('does not look at the media table for other prefixes', function () {
    mediaWithLegacyPath('digerleri/a.webp');

    $queries = mediaQueries(fn () => $this->get('/digerleri/a.webp')->assertNotFound());

    expect($queries)->toBe([]);
});

it('does not count hits for image redirects', function () {
    mediaWithLegacyPath('image/a.webp');

    $this->get('/image/a.webp')->assertStatus(301);

    expect(DB::table('redirects')->count())->toBe(0);
});

it('refuses dot segments and encoded slashes without a lookup', function () {
    mediaWithLegacyPath('image/../.env');

    $queries = mediaQueries(function () {
        $this->get('/image/%2e%2e/.env')->assertNotFound();
        $this->get('/image/a/%2e%2e/b.webp')->assertNotFound();
        $this->get('/uploads//etc/passwd')->assertNotFound();
        $this->get('/uploads/%00x.webp')->assertNotFound();
    });

    expect($queries)->toBe([]);
});

it('prefers a stored redirect over the media lookup', function () {
    mediaWithLegacyPath('image/a.webp');
    DB::table('redirects')->insert(['from_path' => '/image/a.webp', 'to_path' => '/ozel', 'status_code' => 301, 'hits' => 0, 'created_at' => now(), 'updated_at' => now()]);

    $this->get('/image/a.webp')->assertRedirect('/ozel');
});

function attachLegacyImage(HasMedia $owner, string $collection, string $legacyPath): Media
{
    return $owner->addMediaFromString(tinyPng())
        ->usingFileName('a.png')
        ->withCustomProperties(['legacy_path' => $legacyPath])
        ->toMediaCollection($collection);
}

it('answers 404 for the image of a trashed person', function () {
    $media = mediaWithLegacyPath('image/Kurumsal/silinen.webp');
    $this->get('/image/Kurumsal/silinen.webp')->assertStatus(301);

    $media->model->delete();

    $this->get('/image/Kurumsal/silinen.webp')->assertNotFound();
});

it('answers 404 when the media has no owner row any more', function () {
    $media = mediaWithLegacyPath('image/Kurumsal/gitti.webp');

    // Removed outside Eloquent, so the media row lingers.
    DB::table('people')->where('id', $media->model_id)->delete();

    $this->get('/image/Kurumsal/gitti.webp')->assertNotFound();
});

it('answers 404 for the cover of a draft post and a scheduled post', function () {
    attachLegacyImage(Post::factory()->create(), 'cover', 'uploads/haber/taslak.webp');
    attachLegacyImage(Post::factory()->scheduled()->create(), 'cover', 'uploads/haber/zamanli.webp');

    $this->get('/uploads/haber/taslak.webp')->assertNotFound();
    $this->get('/uploads/haber/zamanli.webp')->assertNotFound();
});

it('sends the cover of a published post to the new media', function () {
    $media = attachLegacyImage(Post::factory()->published()->create(), 'cover', 'uploads/haber/yayinda.webp');

    $this->get('/uploads/haber/yayinda.webp')->assertStatus(301)->assertRedirect($media->getUrl());
});

it('answers 404 once a published post is trashed', function () {
    $post = Post::factory()->published()->create();
    attachLegacyImage($post, 'cover', 'uploads/haber/cop.webp');

    $post->delete();

    $this->get('/uploads/haber/cop.webp')->assertNotFound();
});

it('follows the gallery for the image of a gallery item', function () {
    $draft = Gallery::factory()->create();
    $published = Gallery::factory()->published()->create();
    $trashed = Gallery::factory()->published()->create();

    attachLegacyImage($draft->items()->create(['alt' => 'a', 'sort_order' => 1]), 'image', 'uploads/galeri/taslak.webp');
    $live = attachLegacyImage($published->items()->create(['alt' => 'b', 'sort_order' => 1]), 'image', 'uploads/galeri/yayinda.webp');
    attachLegacyImage($trashed->items()->create(['alt' => 'c', 'sort_order' => 1]), 'image', 'uploads/galeri/cop.webp');
    $trashed->delete();

    $this->get('/uploads/galeri/taslak.webp')->assertNotFound();
    $this->get('/uploads/galeri/cop.webp')->assertNotFound();
    $this->get('/uploads/galeri/yayinda.webp')->assertStatus(301)->assertRedirect($live->getUrl());
});

it('still sends the image of a person who is not trashed', function () {
    $media = mediaWithLegacyPath('image/Kurumsal/duruyor.webp');

    $this->get('/image/Kurumsal/duruyor.webp')->assertStatus(301)->assertRedirect($media->getUrl());
});
