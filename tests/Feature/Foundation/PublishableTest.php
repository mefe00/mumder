<?php

use Illuminate\Support\Facades\DB;
use Tests\Fixtures\Article;

it('hides drafts and future posts, shows due ones', function () {
    $this->travelTo('2026-12-01 10:00');
    Article::create(['title' => 'a', 'status' => 'draft']);
    Article::create(['title' => 'b', 'status' => 'published', 'published_at' => '2026-12-01 10:01']);
    Article::create(['title' => 'c', 'status' => 'published', 'published_at' => '2026-12-01 09:59']);
    expect(Article::published()->pluck('title')->all())->toBe(['c']);
    $this->travelTo('2026-12-01 10:02');
    expect(Article::published()->count())->toBe(2);
});

it('stamps published_at when publishing without a date', function () {
    $this->freezeSecond();
    expect(Article::create(['title' => 'd', 'status' => 'published'])->published_at->equalTo(now()))->toBeTrue();
});

it('reports the publish state', function () {
    $this->travelTo('2026-12-01 10:00');
    $draft = Article::create(['title' => 'a']);
    $scheduled = Article::create(['title' => 'b', 'status' => 'published', 'published_at' => '2026-12-02 10:00']);
    $live = Article::create(['title' => 'c', 'status' => 'published', 'published_at' => '2026-11-30 10:00']);

    expect($draft->publishState())->toBe('draft')->and($draft->isPublished())->toBeFalse()
        ->and($scheduled->publishState())->toBe('scheduled')->and($scheduled->isScheduled())->toBeTrue()
        ->and($scheduled->isPublished())->toBeFalse()
        ->and($live->publishState())->toBe('published')->and($live->isPublished())->toBeTrue();
});

it('defaults new records to draft', fn () => expect(Article::create(['title' => 'x'])->fresh()->status->value)->toBe('draft'));

it('does not treat a published row without a date as live', function () {
    $a = Article::create(['title' => 'raw']);
    DB::table('fixture_articles')->where('id', $a->id)->update(['status' => 'published', 'published_at' => null]);

    expect(Article::published()->count())->toBe(0)
        ->and($a->fresh()->isPublished())->toBeFalse();
});
