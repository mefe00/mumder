<?php

use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\Conversions\Jobs\PerformConversionsJob;
use Tests\Fixtures\Article;

it('generates WebP conversions for the cover', function () {
    Storage::fake('public');
    Storage::fake('local');

    $path = sys_get_temp_dir().'/cover-'.uniqid().'.png';
    $image = imagecreatetruecolor(1600, 900);
    imagepng($image, $path);

    $article = Article::create(['title' => 'Kapaklı']);
    $media = $article->addMedia($path)->toMediaCollection('cover');

    expect($media->fresh()->hasGeneratedConversion('960'))->toBeTrue()
        ->and($article->coverUrl())->toEndWith('conversions/'.pathinfo($media->file_name, PATHINFO_FILENAME).'-960.webp')
        ->and($article->coverUrl('1440'))->toEndWith('-1440.webp')
        ->and($article->ogImageUrl())->toBe($media->getUrl())
        ->and($article->ogImageUrl())->not->toEndWith('.webp');

    @unlink($path);
});

it('falls back to the original image while the WebP conversions are still queued', function () {
    Storage::fake('public');
    Storage::fake('local');
    Queue::fake();
    config(['media-library.queue_conversions_by_default' => true]);

    $path = sys_get_temp_dir().'/cover-'.uniqid().'.png';
    $image = imagecreatetruecolor(1600, 900);
    imagepng($image, $path);

    $article = Article::create(['title' => 'Kuyrukta']);
    $media = $article->addMedia($path)->toMediaCollection('cover');

    Queue::assertPushed(PerformConversionsJob::class);

    $original = $media->getUrl();

    expect($media->fresh()->hasGeneratedConversion('960'))->toBeFalse()
        ->and($original)->not->toContain('conversions/')
        ->and($original)->not->toEndWith('.webp')
        ->and($article->coverUrl())->toBe($original)
        ->and($article->coverUrl('1440'))->toBe($original)
        ->and($article->ogImageUrl())->toBe($original);

    @unlink($path);
});

it('has no cover url without media', fn () => expect(Article::create(['title' => 'x'])->coverUrl())->toBeNull());
