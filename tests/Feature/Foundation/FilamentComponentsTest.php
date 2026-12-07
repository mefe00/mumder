<?php

use App\Filament\Actions\PreviewAction;
use App\Filament\Tables\StatusColumn;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\Fixtures\Article;
use Tests\Fixtures\ArticleFormFixture;

it('renders the shared form sections', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(ArticleFormFixture::class)
        ->assertSee('Alternatif metin')
        ->assertSee('Odak noktası')
        ->assertSee('SEO')
        ->assertSee('Yayın')
        ->assertFormSet(['status' => 'draft', 'cover_focal_x' => 50, 'cover_focal_y' => 50]);
});

it('limits status to draft without the publish permission', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(ArticleFormFixture::class)
        ->assertFormFieldDisabled('status')
        ->assertSchemaComponentExists('status', checkComponentUsing: fn ($select) => $select->getOptions() === ['draft' => 'Taslak']);
});

it('offers both statuses with the publish permission', function () {
    Gate::define('posts.publish', fn () => true);
    $this->actingAs(User::factory()->create());

    Livewire::test(ArticleFormFixture::class)
        ->assertFormFieldEnabled('status')
        ->assertSchemaComponentExists('status', checkComponentUsing: fn ($select) => $select->getOptions() === ['draft' => 'Taslak', 'published' => 'Yayında']);
});

it('bounds the alt text and SEO title length', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(ArticleFormFixture::class)
        ->fillForm(['cover_alt' => str_repeat('a', 161), 'seo_title' => str_repeat('b', 71)])
        ->call('submit')
        ->assertHasFormErrors(['cover_alt' => 'max', 'seo_title' => 'max']);
});

it('shows the publish state as a coloured badge', function () {
    $this->travelTo('2026-12-01 10:00');
    $draft = Article::create(['title' => 'a']);
    $scheduled = Article::create(['title' => 'b', 'status' => 'published', 'published_at' => '2026-12-02 10:00']);

    expect(StatusColumn::make()->isBadge())->toBeTrue()
        ->and(StatusColumn::stateFor($draft))->toBe('draft')
        ->and(StatusColumn::stateFor($scheduled))->toBe('scheduled');
});

it('labels the scheduled state like the publish filter', function () {
    $this->travelTo('2026-12-01 10:00');
    $scheduled = Article::create(['title' => 'b', 'status' => 'published', 'published_at' => '2026-12-02 10:00']);

    expect(StatusColumn::make()->record($scheduled)->formatState(StatusColumn::stateFor($scheduled)))->toBe('Zamanlanmış');
});

it('links the preview action to the signed url in a new tab', function () {
    $article = Article::create(['title' => 'a']);
    $action = PreviewAction::make()->record($article);

    expect($action->getName())->toBe('preview')
        ->and($action->getLabel())->toBe('Sitede önizle')
        ->and($action->getUrl())->toBe($article->previewUrl())
        ->and($action->shouldOpenUrlInNewTab())->toBeTrue();
});
