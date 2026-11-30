<?php

use App\Enums\PostType;
use App\Enums\PublishStatus;
use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Models\Gallery;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

function validPostData(array $overrides = []): array
{
    return [
        'type' => 'haber',
        'title' => 'Derneğimizden yeni bir etkinlik',
        'body' => '<p>Gövde metni.</p>',
        ...$overrides,
    ];
}

it('lets the editor manage and the viewer only read posts', function () {
    $post = Post::factory()->create();

    $editor = userWithRole('editor');
    Livewire::actingAs($editor)->test(ListPosts::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$post])
        ->assertActionVisible('create');

    $viewer = userWithRole('izleyici');
    Livewire::actingAs($viewer)->test(ListPosts::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$post])
        ->assertActionHidden('create');

    $this->actingAs($viewer)->get('/panel/posts/create')->assertForbidden();
    $this->actingAs($viewer)->get("/panel/posts/{$post->id}/edit")->assertForbidden();
    $this->actingAs($viewer)->get("/panel/posts/{$post->id}")->assertOk();
});

it('validates the required post fields', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreatePost::class)
        ->fillForm(['type' => null, 'title' => null, 'body' => null])
        ->call('create')
        ->assertHasFormErrors(['type' => 'required', 'title' => 'required', 'body']);
});

it('creates a post and fills the slug automatically', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreatePost::class)
        ->fillForm(validPostData(['slug' => null]))
        ->call('create')
        ->assertHasNoFormErrors();

    $post = Post::query()->firstOrFail();

    expect($post->slug)->toBe('dernegimizden-yeni-bir-etkinlik')
        ->and($post->type)->toBe(PostType::Haber)
        ->and($post->status)->toBe(PublishStatus::Draft);
});

it('limits the excerpt to 300 characters', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreatePost::class)
        ->fillForm(validPostData(['excerpt' => str_repeat('a', 301)]))
        ->call('create')
        ->assertHasFormErrors(['excerpt' => 'max']);
});

it('rejects an unsafe source url', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreatePost::class)
        ->fillForm(validPostData(['source_url' => 'javascript:alert(1)']))
        ->call('create')
        ->assertHasFormErrors(['source_url']);

    Livewire::actingAs(userWithRole('editor'))->test(CreatePost::class)
        ->fillForm(validPostData(['source_url' => 'https://ornek.org/haber/1']))
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Post::query()->value('source_url'))->toBe('https://ornek.org/haber/1');
});

it('never stores script tags from the rich text body', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreatePost::class)
        ->fillForm(validPostData(['body' => '<p>Merhaba</p><script>alert(1)</script><img src=x onerror=alert(1)>']))
        ->call('create')
        ->assertHasNoFormErrors();

    $body = Post::query()->firstOrFail()->body;

    expect($body)->toContain('Merhaba')
        ->and($body)->not->toContain('<script')
        ->and($body)->not->toContain('onerror');
});

it('keeps the duplicate marker out of mass assignment', function () {
    $original = Post::factory()->create();
    $post = Post::create(validPostData(['possible_duplicate_of_id' => $original->id]));

    expect($post->fresh()->possible_duplicate_of_id)->toBeNull();
});

it('returns only unexpired, published, featured posts from featured()', function () {
    $this->travelTo('2026-12-10 12:00');

    $open = Post::factory()->published()->create(['is_featured' => true, 'featured_until' => null]);
    $future = Post::factory()->published()->create(['is_featured' => true, 'featured_until' => now()->addDay()]);
    $expired = Post::factory()->published()->create(['is_featured' => true, 'featured_until' => now()->subMinute()]);
    $notFeatured = Post::factory()->published()->create(['is_featured' => false]);
    $draft = Post::factory()->create(['is_featured' => true]);
    $scheduled = Post::factory()->scheduled()->create(['is_featured' => true]);

    expect(Post::featured()->pluck('id')->all())
        ->toEqualCanonicalizing([$open->id, $future->id])
        ->not->toContain($expired->id, $notFeatured->id, $draft->id, $scheduled->id);
});

it('lists only possible duplicates with the duplicate filter', function () {
    $original = Post::factory()->create();
    $duplicate = Post::factory()->create();
    $duplicate->forceFill(['possible_duplicate_of_id' => $original->id])->save();

    Livewire::actingAs(userWithRole('editor'))->test(ListPosts::class)
        ->filterTable('possible_duplicate', true)
        ->assertCanSeeTableRecords([$duplicate])
        ->assertCanNotSeeTableRecords([$original]);
});

it('filters by type, status and featured flag', function () {
    $this->travelTo('2026-12-10 12:00');

    $news = Post::factory()->published()->create(['type' => PostType::Haber]);
    $announcement = Post::factory()->create(['type' => PostType::Duyuru, 'is_featured' => true]);
    $scheduled = Post::factory()->scheduled()->create(['type' => PostType::Haber]);

    $component = Livewire::actingAs(userWithRole('editor'))->test(ListPosts::class);

    $component->filterTable('type', 'duyuru')
        ->assertCanSeeTableRecords([$announcement])
        ->assertCanNotSeeTableRecords([$news, $scheduled]);

    $component->removeTableFilter('type')->filterTable('status', 'published')
        ->assertCanSeeTableRecords([$news])
        ->assertCanNotSeeTableRecords([$announcement, $scheduled]);

    $component->filterTable('status', 'scheduled')
        ->assertCanSeeTableRecords([$scheduled])
        ->assertCanNotSeeTableRecords([$news, $announcement]);

    $component->filterTable('status', 'draft')
        ->assertCanSeeTableRecords([$announcement])
        ->assertCanNotSeeTableRecords([$news, $scheduled]);

    $component->removeTableFilter('status')->filterTable('is_featured', true)
        ->assertCanSeeTableRecords([$announcement])
        ->assertCanNotSeeTableRecords([$news, $scheduled]);
});

it('shows type labels and searches by title', function () {
    $match = Post::factory()->create(['title' => 'Mezuniyet töreni', 'type' => PostType::Duyuru]);
    $other = Post::factory()->create(['title' => 'Bambaşka']);

    Livewire::actingAs(userWithRole('editor'))->test(ListPosts::class)
        ->assertSee('Duyuru')
        ->searchTable('Mezuniyet')
        ->assertCanSeeTableRecords([$match])
        ->assertCanNotSeeTableRecords([$other]);
});

it('deletes to the trash and restores', function () {
    $post = Post::factory()->create();
    $component = Livewire::actingAs(userWithRole('editor'))->test(ListPosts::class);

    $component->callAction(TestAction::make('delete')->table($post));
    expect(Post::query()->count())->toBe(0)->and(Post::onlyTrashed()->count())->toBe(1);

    $component->assertCanNotSeeTableRecords([$post])
        ->filterTable('trashed', false)
        ->assertCanSeeTableRecords([$post])
        ->callAction(TestAction::make('restore')->table($post));

    expect(Post::query()->count())->toBe(1);
});

it('lets bulk actions publish and revert to draft', function () {
    $a = Post::factory()->create();
    $b = Post::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(ListPosts::class)
        ->selectTableRecords([$a->id, $b->id])
        ->callAction(TestAction::make('publish')->table()->bulk());

    expect($a->fresh()->status)->toBe(PublishStatus::Published)
        ->and($b->fresh()->published_at)->not->toBeNull();

    Livewire::actingAs(userWithRole('editor'))->test(ListPosts::class)
        ->selectTableRecords([$a->id, $b->id])
        ->callAction(TestAction::make('unpublish')->table()->bulk());

    expect($a->fresh()->status)->toBe(PublishStatus::Draft);
});

it('hides the bulk publish actions without the publish permission', function () {
    $this->seed(RolesSeeder::class);
    $user = User::factory()->create();
    $user->givePermissionTo(['posts.view_any', 'posts.view', 'posts.update', 'posts.delete']);
    $post = Post::factory()->create();

    Livewire::actingAs($user)->test(ListPosts::class)
        ->selectTableRecords([$post->id])
        ->assertActionHidden(TestAction::make('publish')->table()->bulk())
        ->assertActionHidden(TestAction::make('unpublish')->table()->bulk());
});

it('shows a gallery selection and keeps the relation', function () {
    $gallery = Gallery::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(CreatePost::class)
        ->fillForm(validPostData(['gallery_id' => $gallery->id]))
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Post::query()->firstOrFail()->gallery->is($gallery))->toBeTrue();
});

it('edits an existing post', function () {
    $post = Post::factory()->create(['title' => 'Eski başlık']);

    Livewire::actingAs(userWithRole('editor'))->test(EditPost::class, ['record' => $post->id])
        ->fillForm(['title' => 'Yeni başlık'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($post->fresh()->title)->toBe('Yeni başlık');
});

it('leaves trashed records alone and keeps the date of an already published post in bulk actions', function () {
    $draft = Post::factory()->create(['status' => PublishStatus::Draft]);
    $published = Post::factory()->create(['status' => PublishStatus::Published, 'published_at' => now()->subYear()->startOfSecond()]);
    $trashedDraft = Post::factory()->create(['status' => PublishStatus::Draft]);
    $trashedDraft->delete();
    $trashedPublished = Post::factory()->create(['status' => PublishStatus::Published, 'published_at' => now()->subDay()]);
    $trashedPublished->delete();
    $originalDate = $published->fresh()->published_at;

    $all = [$draft->id, $published->id, $trashedDraft->id, $trashedPublished->id];

    Livewire::actingAs(userWithRole('editor'))->test(ListPosts::class)
        ->filterTable('trashed', 1)
        ->selectTableRecords($all)
        ->callAction(TestAction::make('publish')->table()->bulk());

    expect($draft->fresh()->status)->toBe(PublishStatus::Published)
        ->and($published->fresh()->published_at->equalTo($originalDate))->toBeTrue()
        ->and($trashedDraft->fresh()->status)->toBe(PublishStatus::Draft);

    Livewire::actingAs(userWithRole('editor'))->test(ListPosts::class)
        ->filterTable('trashed', 1)
        ->selectTableRecords($all)
        ->callAction(TestAction::make('unpublish')->table()->bulk());

    expect($trashedPublished->fresh()->status)->toBe(PublishStatus::Published)
        ->and($draft->fresh()->status)->toBe(PublishStatus::Draft);
});

it('builds the excerpt text from the excerpt, else from the body with spaced paragraphs', function () {
    $withExcerpt = Post::factory()->create(['excerpt' => '<p>Kısa</p><p>özet</p>', 'body' => '<p>Gövde</p>']);
    $withoutExcerpt = Post::factory()->create(['excerpt' => null, 'body' => '<p>Birinci</p><p>İkinci</p>']);

    expect($withExcerpt->excerptText())->toBe('Kısa özet')
        ->and($withoutExcerpt->excerptText())->toBe('Birinci İkinci');
});

it('limits the excerpt text to 180 characters by default', function () {
    $post = Post::factory()->create(['excerpt' => null, 'body' => '<p>'.str_repeat('a', 300).'</p>']);

    expect(mb_strlen($post->excerptText()))->toBe(180)
        ->and($post->excerptText())->toEndWith('…')
        ->and(mb_strlen($post->excerptText(50)))->toBe(50);
});

it('gives the public news address', function () {
    $post = Post::factory()->create(['slug' => 'yeni-haber']);

    expect($post->url())->toBe('/medya/haberler/yeni-haber');
});
