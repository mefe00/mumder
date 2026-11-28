<?php

use Illuminate\Support\Facades\Storage;
use Tests\Fixtures\Article;

it('generates WebP conversions for the cover and falls back to the original', function () {
    Storage::fake('public');

    $path = sys_get_temp_dir().'/cover-'.uniqid().'.png';
    $image = imagecreatetruecolor(1600, 900);
    imagepng($image, $path);

    $article = Article::create(['title' => 'Kapaklı']);
    $media = $article->addMedia($path)->toMediaCollection('cover');

    expect($media->fresh()->hasGeneratedConversion('960'))->toBeTrue()
        ->and($article->coverUrl())->toEndWith('conversions/'.pathinfo($media->file_name, PATHINFO_FILENAME).'-960.webp')
        ->and($article->coverUrl('1440'))->toEndWith('-1440.webp')
        ->and($article->ogImageUrl())->toBe($article->coverUrl());

    @unlink($path);
});

it('has no cover url without media', fn () => expect(Article::create(['title' => 'x'])->coverUrl())->toBeNull());
