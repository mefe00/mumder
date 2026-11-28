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
