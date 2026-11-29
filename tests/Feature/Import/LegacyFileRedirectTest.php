<?php

use App\Models\Person;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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
