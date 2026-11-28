<?php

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
