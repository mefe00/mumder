<?php

use App\Settings\SeoSettings;
use Illuminate\Support\Facades\Storage;
use Tests\Fixtures\Article;

it('falls back to title and plain-text body', function () {
    $a = Article::create(['title' => 'Başlık', 'body' => '<p>'.str_repeat('kelime ', 40).'</p>']);
    expect($a->seoTitle())->toBe('Başlık')->and(mb_strlen($a->seoDescription()))->toBeLessThanOrEqual(160)
        ->and($a->seoDescription())->not->toContain('<p>');
});

it('prefers explicit SEO fields', function () {
    $a = Article::create(['title' => 'Başlık', 'body' => '<p>gövde</p>', 'seo_title' => 'Özel', 'seo_description' => 'Açıklama']);
    expect($a->seoTitle())->toBe('Özel')->and($a->seoDescription())->toBe('Açıklama');
});

it('returns an empty description without a body', fn () => expect(Article::create(['title' => 'x'])->seoDescription())->toBe(''));

it('has no OG image without media', fn () => expect(Article::create(['title' => 'x'])->ogImageUrl())->toBeNull());

it('does not split a word at inline tags', fn () => expect(Article::create(['title' => 'x', 'body' => '<p>Mer<b>ha</b>ba <em>dünya</em></p>'])->seoDescription())->toBe('Merhaba dünya'));

it('puts a single space between block elements', function () {
    $a = Article::create(['title' => 'x', 'body' => '<p>Birinci</p><p>İkinci</p><ul><li>Üç</li><li>Dört</li></ul>Beş<br>Altı']);
    expect($a->seoDescription())->toBe('Birinci İkinci Üç Dört Beş Altı');
});

function seoImagePath(): string
{
    $path = sys_get_temp_dir().'/seo-'.uniqid().'.png';
    imagepng(imagecreatetruecolor(1200, 630), $path);

    return $path;
}

it('prefers the SEO og_image original over the cover', function () {
    Storage::fake('public');
    Storage::fake('local');

    $a = Article::create(['title' => 'x']);
    $a->addMedia(seoImagePath())->toMediaCollection('cover');
    $og = $a->addMedia(seoImagePath())->toMediaCollection('og_image');

    expect($a->ogImageUrl())->toBe($og->getUrl());
});

it('falls back to the cover original, not its WebP conversion', function () {
    Storage::fake('public');
    Storage::fake('local');

    $a = Article::create(['title' => 'x']);
    $cover = $a->addMedia(seoImagePath())->toMediaCollection('cover');

    expect($a->ogImageUrl())->toBe($cover->getUrl())
        ->and($a->ogImageUrl())->not->toContain('conversions/');
});

it('falls back to the default OG image of the SEO settings', function () {
    Storage::fake('public');
    Storage::disk('public')->put('settings/varsayilan.png', 'x');

    $settings = app(SeoSettings::class);
    $settings->default_og_image_path = 'settings/varsayilan.png';
    $settings->save();

    expect(Article::create(['title' => 'x'])->ogImageUrl())->toBe(Storage::disk('public')->url('settings/varsayilan.png'));
});

it('has no OG image when neither media nor a settings default exists', function () {
    Storage::fake('public');

    expect(Article::create(['title' => 'x'])->ogImageUrl())->toBeNull();
});
