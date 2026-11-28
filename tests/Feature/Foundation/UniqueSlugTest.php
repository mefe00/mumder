<?php

use Tests\Fixtures\Article;

it('transliterates Turkish', fn () => expect(Article::create(['title' => 'Işık Ağacı Şöleni'])->slug)->toBe('isik-agaci-soleni'));

it('skips slugs held by trashed records', function () {
    Article::create(['title' => 'İftar 2026'])->delete();
    expect(Article::create(['title' => 'İftar 2026'])->slug)->toBe('iftar-2026-2');
});

it('keeps counting up for further duplicates', function () {
    Article::create(['title' => 'Aynı']);
    Article::create(['title' => 'Aynı']);
    expect(Article::create(['title' => 'Aynı'])->slug)->toBe('ayni-3');
});

it('does not change slug when the title changes', function () {
    $a = Article::create(['title' => 'Eski']);
    $a->update(['title' => 'Yeni']);
    expect($a->fresh()->slug)->toBe('eski');
});

it('keeps a slug that was provided', fn () => expect(Article::create(['title' => 'x', 'slug' => 'ozel'])->slug)->toBe('ozel'));

it('keeps a numbered slug within the 100 character column', function () {
    $title = str_repeat('a', 100);
    $first = Article::create(['title' => $title]);
    $second = Article::create(['title' => $title]);
    $third = Article::create(['title' => $title]);

    expect(mb_strlen($first->slug))->toBe(100)
        ->and(mb_strlen($second->fresh()->slug))->toBeLessThanOrEqual(100)
        ->and(mb_strlen($third->fresh()->slug))->toBeLessThanOrEqual(100)
        ->and(collect([$first->slug, $second->slug, $third->slug])->unique())->toHaveCount(3)
        ->and($second->slug)->toEndWith('-2');
});
