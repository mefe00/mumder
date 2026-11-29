<?php

use App\Enums\PageTemplate;
use App\Enums\PublishStatus;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\Board;
use App\Models\MenuItem;
use App\Models\Page;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

function validPageData(array $overrides = []): array
{
    return [
        'title' => 'Tarihçemiz',
        'template' => 'default',
        'body' => '<p>Dernek tarihi.</p>',
        ...$overrides,
    ];
}

it('lets the editor manage and the viewer only read pages', function () {
    $page = Page::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(ListPages::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$page])
        ->assertActionVisible('create');

    $viewer = userWithRole('izleyici');
    Livewire::actingAs($viewer)->test(ListPages::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$page])
        ->assertActionHidden('create');

    $this->actingAs($viewer)->get('/panel/pages/create')->assertForbidden();
    $this->actingAs($viewer)->get("/panel/pages/{$page->id}/edit")->assertForbidden();
    $this->actingAs($viewer)->get("/panel/pages/{$page->id}")->assertOk();
});

it('validates the required page fields', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreatePage::class)
        ->fillForm(['title' => null, 'template' => null, 'body' => null])
        ->call('create')
        ->assertHasFormErrors(['title' => 'required', 'template' => 'required', 'body']);
});

it('creates a draft page, fills the slug and keeps it out of the published scope', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreatePage::class)
        ->fillForm(validPageData())
        ->call('create')
        ->assertHasNoFormErrors();

    $page = Page::query()->firstOrFail();

    expect($page->slug)->toBe('tarihcemiz')
        ->and($page->template)->toBe(PageTemplate::Default)
        ->and($page->status)->toBe(PublishStatus::Draft)
        ->and(Page::published()->count())->toBe(0);
});

it('requires a board for the board template and checks that it exists', function () {
    $editor = userWithRole('editor');

    Livewire::actingAs($editor)->test(CreatePage::class)
        ->fillForm(validPageData(['template' => 'board', 'body' => null]))
        ->call('create')
        ->assertHasFormErrors(['template_options.board_id' => 'required']);

    Livewire::actingAs($editor)->test(CreatePage::class)
        ->fillForm(validPageData(['template' => 'board', 'template_options' => ['board_id' => 9999]]))
        ->call('create')
        ->assertHasFormErrors(['template_options.board_id']);

    $board = Board::factory()->create();

    Livewire::actingAs($editor)->test(CreatePage::class)
        ->fillForm(validPageData(['template' => 'board', 'body' => null, 'template_options' => ['board_id' => $board->id]]))
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Page::query()->firstOrFail()->template_options)->toBe(['board_id' => $board->id]);
});

it('validates the representatives scope, the form type and the category options', function () {
    $editor = userWithRole('editor');

    Livewire::actingAs($editor)->test(CreatePage::class)
        ->fillForm(validPageData(['template' => 'representatives', 'template_options' => ['scope' => 'dunya']]))
        ->call('create')
        ->assertHasFormErrors(['template_options.scope']);

    Livewire::actingAs($editor)->test(CreatePage::class)
        ->fillForm(validPageData(['template' => 'form', 'template_options' => ['form_type' => 'bilinmeyen']]))
        ->call('create')
        ->assertHasFormErrors(['template_options.form_type']);

    Livewire::actingAs($editor)->test(CreatePage::class)
        ->fillForm(validPageData(['template' => 'documents', 'template_options' => ['category' => 'uydurma']]))
        ->call('create')
        ->assertHasFormErrors(['template_options.category']);

    Livewire::actingAs($editor)->test(CreatePage::class)
        ->fillForm(validPageData(['template' => 'faq', 'template_options' => ['category' => 'burs']]))
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Page::query()->firstOrFail()->template_options)->toBe(['category' => 'burs']);
});

it('drops template options that do not belong to the chosen template', function () {
    $page = Page::factory()->create(['template' => PageTemplate::Faq, 'template_options' => ['category' => 'burs']]);

    $page->update(['template' => PageTemplate::Default]);

    expect($page->fresh()->template_options)->toBeNull();

    $page->update(['template' => PageTemplate::Representatives, 'template_options' => ['scope' => 'il', 'board_id' => 5]]);

    expect($page->fresh()->template_options)->toBe(['scope' => 'il']);
});

it('builds the path from the slugs of the ancestors', function () {
    $about = Page::factory()->create(['slug' => 'hakkimizda']);
    $history = Page::factory()->create(['slug' => 'tarihcemiz', 'parent_id' => $about->id]);
    $deep = Page::factory()->create(['slug' => 'derin', 'parent_id' => $history->id]);

    expect($about->path())->toBe('/hakkimizda')
        ->and($history->path())->toBe('/hakkimizda/tarihcemiz')
        ->and($deep->fresh()->path())->toBe('/hakkimizda/tarihcemiz/derin');
});

it('knows which section a page belongs to', function () {
    $about = Page::factory()->create(['slug' => 'hakkimizda']);
    $history = Page::factory()->create(['slug' => 'tarihcemiz', 'parent_id' => $about->id]);
    $scholarship = Page::factory()->create(['slug' => 'burs']);
    $program = Page::factory()->create(['slug' => 'burs-programi', 'parent_id' => $scholarship->id]);

    expect($program->isInSection('burs'))->toBeTrue()
        ->and($scholarship->isInSection('burs'))->toBeTrue()
        ->and($history->isInSection('burs'))->toBeFalse()
        ->and($about->isInSection('burs'))->toBeFalse()
        ->and($history->isInSection('hakkimizda'))->toBeTrue();
});

it('rejects a parent that is the page itself or one of its descendants', function () {
    $root = Page::factory()->create();
    $child = Page::factory()->create(['parent_id' => $root->id]);
    $grandchild = Page::factory()->create(['parent_id' => $child->id]);

    expect(fn () => $root->update(['parent_id' => $root->id]))->toThrow(ValidationException::class)
        ->and(fn () => $root->update(['parent_id' => $grandchild->id]))->toThrow(ValidationException::class);

    expect($root->fresh()->parent_id)->toBeNull();

    Livewire::actingAs(userWithRole('editor'))->test(EditPage::class, ['record' => $root->getKey()])
        ->fillForm(['parent_id' => $grandchild->id])
        ->call('save')
        ->assertHasFormErrors(['parent_id']);

    expect($root->fresh()->parent_id)->toBeNull();
});

it('limits the slug format and keeps it unique', function () {
    Page::factory()->create(['slug' => 'tarihcemiz']);
    $editor = userWithRole('editor');

    Livewire::actingAs($editor)->test(CreatePage::class)
        ->fillForm(validPageData(['slug' => 'tarihcemiz']))
        ->call('create')
        ->assertHasFormErrors(['slug' => 'unique']);

    Livewire::actingAs($editor)->test(CreatePage::class)
        ->fillForm(validPageData(['slug' => 'Büyük Harf']))
        ->call('create')
        ->assertHasFormErrors(['slug' => 'regex']);
});

it('refuses a reserved root slug and states why', function (string $slug) {
    Livewire::actingAs(userWithRole('editor'))->test(CreatePage::class)
        ->fillForm(validPageData(['slug' => $slug, 'parent_id' => null]))
        ->call('create')
        ->assertHasFormErrors(['slug']);

    expect(Page::query()->count())->toBe(0);
})->with([
    'panel', 'panel-dosya', 'onizleme', 'storage', 'medya', 'faaliyetler', 'mezunlar',
    'livewire', 'filament', 'up', 'api', 'sitemap.xml', 'robots.txt',
]);

it('names the reserved slug in the error message', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreatePage::class)
        ->fillForm(validPageData(['slug' => 'panel']))
        ->call('create')
        ->assertHasFormErrors(['slug' => 'Bu bağlantı adı site tarafından ayrılmış; üst sayfası olmayan bir sayfada kullanılamaz.']);
});

it('refuses a reserved slug that would be generated from the title of a root page', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreatePage::class)
        ->fillForm(validPageData(['title' => 'Medya', 'slug' => null]))
        ->call('create')
        ->assertHasFormErrors(['title']);

    expect(Page::query()->count())->toBe(0);
});

it('allows a reserved word as the slug of a child page', function () {
    $parent = Page::factory()->create(['slug' => 'hakkimizda']);

    Livewire::actingAs(userWithRole('editor'))->test(CreatePage::class)
        ->fillForm(validPageData(['slug' => 'medya', 'parent_id' => $parent->id]))
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Page::query()->where('slug', 'medya')->value('parent_id'))->toBe($parent->id);
});

it('refuses to move a child page with a reserved slug to the root', function () {
    $parent = Page::factory()->create(['slug' => 'hakkimizda']);
    $child = Page::factory()->create(['slug' => 'api', 'parent_id' => $parent->id]);

    Livewire::actingAs(userWithRole('editor'))->test(EditPage::class, ['record' => $child->getKey()])
        ->fillForm(['parent_id' => null])
        ->call('save')
        ->assertHasFormErrors(['slug']);

    expect($child->fresh()->parent_id)->toBe($parent->id);
});

it('moves a page to the trash and restores it', function () {
    $page = Page::factory()->create();
    $editor = userWithRole('editor');

    Livewire::actingAs($editor)->test(EditPage::class, ['record' => $page->getKey()])
        ->callAction(DeleteAction::class);

    expect($page->fresh()->trashed())->toBeTrue();

    Livewire::actingAs($editor)->test(ListPages::class)
        ->assertCanNotSeeTableRecords([$page])
        ->filterTable('trashed', 0)
        ->assertCanSeeTableRecords([$page])
        ->callAction(TestAction::make('restore')->table($page));

    expect($page->fresh()->trashed())->toBeFalse();
});

it('keeps the children when the parent is deleted for good', function () {
    $parent = Page::factory()->create();
    $child = Page::factory()->create(['parent_id' => $parent->id]);

    $parent->forceDelete();

    expect($child->fresh()->parent_id)->toBeNull();
});

it('refuses to force-delete a page that still has child pages, and deletes it once they are gone', function () {
    $parent = Page::factory()->create(['slug' => 'ust']);
    $child = Page::factory()->create(['slug' => 'alt', 'parent_id' => $parent->id]);
    $parent->delete();

    $editor = userWithRole('editor');

    Livewire::actingAs($editor)->test(ListPages::class)
        ->filterTable('trashed', 0)
        ->assertCanSeeTableRecords([$parent])
        ->callAction(TestAction::make('forceDelete')->table($parent))
        ->assertNotified('Kalıcı silme yapılamadı');

    expect(Page::withTrashed()->whereKey($parent->id)->exists())->toBeTrue()
        ->and($child->fresh()->parent_id)->toBe($parent->id);

    $child->forceDelete();

    Livewire::actingAs($editor)->test(ListPages::class)
        ->filterTable('trashed', 0)
        ->callAction(TestAction::make('forceDelete')->table($parent));

    expect(Page::withTrashed()->whereKey($parent->id)->exists())->toBeFalse();
});

it('counts trashed child pages when guarding a force delete', function () {
    $parent = Page::factory()->create();
    $child = Page::factory()->create(['parent_id' => $parent->id]);
    $child->delete();
    $parent->delete();

    Livewire::actingAs(userWithRole('editor'))->test(EditPage::class, ['record' => $parent->getKey()])
        ->callAction('forceDelete')
        ->assertNotified('Kalıcı silme yapılamadı');

    expect(Page::withTrashed()->whereKey($parent->id)->exists())->toBeTrue();
});

it('refuses to force-delete a page that a menu item links to', function () {
    $page = Page::factory()->create(['title' => 'Bağlı Sayfa']);
    $item = MenuItem::factory()->forPage($page)->create();
    $page->delete();

    Livewire::actingAs(userWithRole('editor'))->test(EditPage::class, ['record' => $page->getKey()])
        ->callAction('forceDelete')
        ->assertNotified('Kalıcı silme yapılamadı');

    expect(Page::withTrashed()->whereKey($page->id)->exists())->toBeTrue()
        ->and($item->fresh()->page_id)->toBe($page->id);
});

it('blocks bulk force delete when any selected page is referenced, and deletes the free ones otherwise', function () {
    $linked = Page::factory()->create();
    MenuItem::factory()->forPage($linked)->create();
    $free = Page::factory()->create();
    $linked->delete();
    $free->delete();

    $editor = userWithRole('editor');

    Livewire::actingAs($editor)->test(ListPages::class)
        ->filterTable('trashed', 0)
        ->selectTableRecords([$linked->id, $free->id])
        ->callAction(TestAction::make('forceDelete')->table()->bulk())
        ->assertNotified('Kalıcı silme yapılamadı');

    expect(Page::withTrashed()->count())->toBe(2);

    Livewire::actingAs($editor)->test(ListPages::class)
        ->filterTable('trashed', 0)
        ->selectTableRecords([$free->id])
        ->callAction(TestAction::make('forceDelete')->table()->bulk());

    expect(Page::withTrashed()->whereKey($free->id)->exists())->toBeFalse();
});

it('lets the editor force-delete from the edit page and in bulk', function () {
    $single = Page::factory()->create();
    $single->delete();
    $a = Page::factory()->create();
    $b = Page::factory()->create();
    $a->delete();
    $b->delete();

    $editor = userWithRole('editor');

    Livewire::actingAs($editor)->test(EditPage::class, ['record' => $single->getKey()])
        ->callAction(ForceDeleteAction::class);

    Livewire::actingAs($editor)->test(ListPages::class)
        ->filterTable('trashed', 0)
        ->selectTableRecords([$a->id, $b->id])
        ->callAction(TestAction::make('forceDelete')->table()->bulk());

    expect(Page::withTrashed()->count())->toBe(0);
});

it('never stores script tags from the rich text body', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreatePage::class)
        ->fillForm(validPageData(['body' => '<p>Merhaba</p><script>alert(1)</script><img src=x onerror=alert(1)>']))
        ->call('create')
        ->assertHasNoFormErrors();

    $body = Page::query()->firstOrFail()->body;

    expect($body)->toContain('Merhaba')
        ->and($body)->not->toContain('<script')
        ->and($body)->not->toContain('onerror');
});

it('shows the path and lets the editor publish pages in bulk', function () {
    $about = Page::factory()->create(['slug' => 'hakkimizda']);
    $history = Page::factory()->create(['slug' => 'tarihcemiz', 'parent_id' => $about->id]);

    $component = Livewire::actingAs(userWithRole('editor'))->test(ListPages::class)
        ->assertCanSeeTableRecords([$about, $history])
        ->assertTableColumnStateSet('path', '/hakkimizda/tarihcemiz', $history);

    $component->selectTableRecords([$history->id])->callAction(TestAction::make('publish')->table()->bulk());

    expect($history->fresh()->status)->toBe(PublishStatus::Published)
        ->and($history->fresh()->published_at)->not->toBeNull();
});

it('filters pages by template and by parent', function () {
    $about = Page::factory()->create(['slug' => 'hakkimizda']);
    $child = Page::factory()->create(['parent_id' => $about->id, 'template' => PageTemplate::Contact]);
    $other = Page::factory()->create(['template' => PageTemplate::Default]);

    Livewire::actingAs(userWithRole('editor'))->test(ListPages::class)
        ->filterTable('template', 'contact')
        ->assertCanSeeTableRecords([$child])
        ->assertCanNotSeeTableRecords([$about, $other])
        ->removeTableFilter('template')
        ->filterTable('parent_id', $about->id)
        ->assertCanSeeTableRecords([$child])
        ->assertCanNotSeeTableRecords([$about, $other]);
});

it('reorders pages and keeps the viewer from doing so', function () {
    $first = Page::factory()->create();
    $second = Page::factory()->create();

    expect($second->sort_order)->toBeGreaterThan($first->sort_order);

    Livewire::actingAs(userWithRole('izleyici'))->test(ListPages::class)
        ->call('reorderTable', [$second->id, $first->id]);

    expect($first->fresh()->sort_order)->toBeLessThan($second->fresh()->sort_order);

    Livewire::actingAs(userWithRole('editor'))->test(ListPages::class)
        ->call('reorderTable', [$second->id, $first->id]);

    expect($second->fresh()->sort_order)->toBeLessThan($first->fresh()->sort_order);
});

it('offers a preview of a page', function () {
    $page = Page::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(EditPage::class, ['record' => $page->getKey()])
        ->assertActionVisible('preview');

    expect($page->previewUrl())->toContain('/onizleme/');
});
