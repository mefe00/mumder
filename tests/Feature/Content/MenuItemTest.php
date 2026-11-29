<?php

use App\Enums\ButtonStyle;
use App\Enums\MenuLocation;
use App\Filament\Resources\MenuItems\Pages\CreateMenuItem;
use App\Filament\Resources\MenuItems\Pages\EditMenuItem;
use App\Filament\Resources\MenuItems\Pages\ListMenuItems;
use App\Filament\Resources\MenuItems\Schemas\MenuItemForm;
use App\Models\MenuItem;
use App\Models\Page;
use Filament\Actions\DeleteAction;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

function validMenuData(array $overrides = []): array
{
    return [
        'location' => 'header',
        'label' => 'Hakkımızda',
        'target_type' => 'link',
        'url' => '/hakkimizda',
        'is_button' => false,
        ...$overrides,
    ];
}

it('lets the editor manage and the viewer only read the menu', function () {
    $item = MenuItem::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(ListMenuItems::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$item])
        ->assertActionVisible('create');

    $viewer = userWithRole('izleyici');
    Livewire::actingAs($viewer)->test(ListMenuItems::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$item])
        ->assertActionHidden('create');

    $this->actingAs($viewer)->get('/panel/menu-items/create')->assertForbidden();
    $this->actingAs($viewer)->get("/panel/menu-items/{$item->id}/edit")->assertForbidden();
    $this->actingAs($viewer)->get("/panel/menu-items/{$item->id}")->assertOk();
});

it('validates the required menu item fields', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateMenuItem::class)
        ->fillForm(['location' => null, 'label' => null, 'target_type' => 'link', 'url' => null])
        ->call('create')
        ->assertHasFormErrors(['location' => 'required', 'label' => 'required', 'url' => 'required']);

    Livewire::actingAs(userWithRole('editor'))->test(CreateMenuItem::class)
        ->fillForm(validMenuData(['target_type' => 'page', 'url' => null, 'page_id' => null]))
        ->call('create')
        ->assertHasFormErrors(['page_id' => 'required']);
});

it('creates an item that points to a page and clears the link', function () {
    $page = Page::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(CreateMenuItem::class)
        ->fillForm(validMenuData(['target_type' => 'page', 'page_id' => $page->id, 'url' => '/eski']))
        ->call('create')
        ->assertHasNoFormErrors();

    $item = MenuItem::query()->firstOrFail();

    expect($item->page_id)->toBe($page->id)
        ->and($item->url)->toBeNull()
        ->and($item->location)->toBe(MenuLocation::Header);
});

it('switches an item from a page to a link without keeping the page', function () {
    $page = Page::factory()->create();
    $item = MenuItem::factory()->forPage($page)->create();

    Livewire::actingAs(userWithRole('editor'))->test(EditMenuItem::class, ['record' => $item->getKey()])
        ->assertFormSet(['target_type' => 'page'])
        ->fillForm(['target_type' => 'link', 'url' => '/medya/haberler'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($item->fresh()->page_id)->toBeNull()
        ->and($item->fresh()->url)->toBe('/medya/haberler');
});

it('rejects a record that has both a page and a url, or neither', function () {
    $page = Page::factory()->create();

    expect(fn () => MenuItem::factory()->create(['page_id' => $page->id, 'url' => '/hakkimizda']))
        ->toThrow(ValidationException::class)
        ->and(fn () => MenuItem::factory()->create(['page_id' => null, 'url' => null]))
        ->toThrow(ValidationException::class);

    expect(MenuItem::query()->count())->toBe(0);
});

it('accepts site paths and safe links but rejects unsafe urls', function () {
    $editor = userWithRole('editor');

    foreach (['javascript:alert(1)', '//evil.example', 'ornek.org/yol', 'data:text/html,x'] as $bad) {
        Livewire::actingAs($editor)->test(CreateMenuItem::class)
            ->fillForm(validMenuData(['url' => $bad]))
            ->call('create')
            ->assertHasFormErrors(['url']);
    }

    foreach (['/medya/haberler', 'https://ornek.org/kayit'] as $good) {
        Livewire::actingAs($editor)->test(CreateMenuItem::class)
            ->fillForm(validMenuData(['url' => $good, 'label' => 'Bağlantı']))
            ->call('create')
            ->assertHasNoFormErrors();
    }

    expect(MenuItem::query()->count())->toBe(2)
        ->and(fn () => MenuItem::factory()->create(['url' => 'javascript:alert(1)']))->toThrow(ValidationException::class);
});

it('allows three levels and rejects a fourth', function () {
    $top = MenuItem::factory()->create(['label' => 'Hakkımızda']);
    $second = MenuItem::factory()->create(['label' => 'Biz Kimiz', 'parent_id' => $top->id]);
    $third = MenuItem::factory()->create(['label' => 'Tarihçemiz', 'parent_id' => $second->id]);

    expect($third->level())->toBe(3);

    expect(fn () => MenuItem::factory()->create(['parent_id' => $third->id]))->toThrow(ValidationException::class);

    Livewire::actingAs(userWithRole('editor'))->test(CreateMenuItem::class)
        ->fillForm(validMenuData(['parent_id' => $third->id, 'label' => 'Dördüncü']))
        ->call('create')
        ->assertHasFormErrors(['parent_id']);

    expect(MenuItem::query()->count())->toBe(3);
});

it('rejects moving an item with children below the third level', function () {
    $top = MenuItem::factory()->create();
    $second = MenuItem::factory()->create(['parent_id' => $top->id]);
    $other = MenuItem::factory()->create();
    $otherChild = MenuItem::factory()->create(['parent_id' => $other->id]);

    // $other has one child; moving it under $second would make a fourth level.
    expect(fn () => $other->update(['parent_id' => $second->id]))->toThrow(ValidationException::class);

    // A leaf may move to the third level.
    $otherChild->update(['parent_id' => $second->id]);

    expect($otherChild->fresh()->level())->toBe(3);
});

it('rejects an item as its own ancestor', function () {
    $top = MenuItem::factory()->create();
    $second = MenuItem::factory()->create(['parent_id' => $top->id]);

    expect(fn () => $top->update(['parent_id' => $top->id]))->toThrow(ValidationException::class)
        ->and(fn () => $top->update(['parent_id' => $second->id]))->toThrow(ValidationException::class);

    Livewire::actingAs(userWithRole('editor'))->test(EditMenuItem::class, ['record' => $top->getKey()])
        ->fillForm(['parent_id' => $second->id])
        ->call('save')
        ->assertHasFormErrors(['parent_id']);
});

it('keeps a child in the menu location of its parent', function () {
    $top = MenuItem::factory()->create(['location' => MenuLocation::Header]);

    expect(fn () => MenuItem::factory()->footer()->create(['parent_id' => $top->id]))->toThrow(ValidationException::class);

    Livewire::actingAs(userWithRole('editor'))->test(CreateMenuItem::class)
        ->fillForm(validMenuData(['location' => 'footer', 'parent_id' => $top->id]))
        ->call('create')
        ->assertHasFormErrors(['parent_id']);
});

it('keeps an item with children in its menu', function () {
    $top = MenuItem::factory()->create();
    MenuItem::factory()->create(['parent_id' => $top->id]);

    expect(fn () => $top->update(['location' => MenuLocation::Footer]))->toThrow(ValidationException::class);
});

it('allows buttons only on the top level of the header', function () {
    $top = MenuItem::factory()->create();

    expect(fn () => MenuItem::factory()->footer()->create(['is_button' => true, 'button_style' => ButtonStyle::Solid]))
        ->toThrow(ValidationException::class)
        ->and(fn () => MenuItem::factory()->create(['parent_id' => $top->id, 'is_button' => true, 'button_style' => ButtonStyle::Outline]))
        ->toThrow(ValidationException::class);

    $editor = userWithRole('editor');

    Livewire::actingAs($editor)->test(CreateMenuItem::class)
        ->fillForm(validMenuData(['location' => 'footer', 'is_button' => true, 'button_style' => 'solid']))
        ->call('create')
        ->assertHasFormErrors(['is_button']);

    Livewire::actingAs($editor)->test(CreateMenuItem::class)
        ->fillForm(validMenuData(['parent_id' => $top->id, 'is_button' => true, 'button_style' => 'solid']))
        ->call('create')
        ->assertHasFormErrors(['is_button']);

    Livewire::actingAs($editor)->test(CreateMenuItem::class)
        ->fillForm(validMenuData(['label' => 'Üye Ol', 'is_button' => true, 'button_style' => 'outline']))
        ->call('create')
        ->assertHasNoFormErrors();

    expect(MenuItem::query()->where('label', 'Üye Ol')->firstOrFail())
        ->is_button->toBeTrue()
        ->button_style->toBe(ButtonStyle::Outline);
});

it('requires a style for a button and drops it for a normal item', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateMenuItem::class)
        ->fillForm(validMenuData(['is_button' => true, 'button_style' => null]))
        ->call('create')
        ->assertHasFormErrors(['button_style' => 'required']);

    $item = MenuItem::factory()->create(['is_button' => false, 'button_style' => ButtonStyle::Solid]);

    expect($item->fresh()->button_style)->toBeNull();
});

it('deletes the children together with their parent', function () {
    $top = MenuItem::factory()->create();
    $child = MenuItem::factory()->create(['parent_id' => $top->id]);

    Livewire::actingAs(userWithRole('editor'))->test(EditMenuItem::class, ['record' => $top->getKey()])
        ->callAction(DeleteAction::class);

    expect(MenuItem::query()->count())->toBe(0)
        ->and(MenuItem::query()->whereKey($child->id)->exists())->toBeFalse();
});

it('detaches the menu item from a page that is removed at the database level', function () {
    $page = Page::factory()->create();
    $item = MenuItem::factory()->forPage($page)->create();

    $page->forceDelete();

    expect($item->fresh()->page_id)->toBeNull();
});

it('filters the menu by location and parent and shows the target', function () {
    $page = Page::factory()->create(['slug' => 'hakkimizda']);
    $header = MenuItem::factory()->forPage($page)->create(['label' => 'Hakkımızda']);
    $child = MenuItem::factory()->create(['label' => 'Alt', 'parent_id' => $header->id, 'url' => '/alt']);
    $footer = MenuItem::factory()->footer()->create(['label' => 'KVKK']);

    Livewire::actingAs(userWithRole('editor'))->test(ListMenuItems::class)
        ->assertTableColumnStateSet('target', '/hakkimizda', $header)
        ->assertTableColumnStateSet('target', '/alt', $child)
        ->filterTable('location', 'footer')
        ->assertCanSeeTableRecords([$footer])
        ->assertCanNotSeeTableRecords([$header, $child])
        ->removeTableFilter('location')
        ->filterTable('parent_id', $header->id)
        ->assertCanSeeTableRecords([$child])
        ->assertCanNotSeeTableRecords([$header, $footer]);
});

it('reorders siblings and keeps the viewer from doing so', function () {
    $first = MenuItem::factory()->create();
    $second = MenuItem::factory()->create();

    Livewire::actingAs(userWithRole('izleyici'))->test(ListMenuItems::class)
        ->call('reorderTable', [$second->id, $first->id]);

    expect($first->fresh()->sort_order)->toBeLessThan($second->fresh()->sort_order);

    Livewire::actingAs(userWithRole('editor'))->test(ListMenuItems::class)
        ->call('reorderTable', [$second->id, $first->id]);

    expect($second->fresh()->sort_order)->toBeLessThan($first->fresh()->sort_order);
});

it('limits the label to 80 characters', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateMenuItem::class)
        ->fillForm(validMenuData(['label' => str_repeat('a', 81)]))
        ->call('create')
        ->assertHasFormErrors(['label' => 'max']);
});

it('limits the footer menu to two levels', function () {
    $top = MenuItem::factory()->footer()->create(['label' => 'Hakkımızda']);
    $second = MenuItem::factory()->footer()->create(['label' => 'Biz Kimiz', 'parent_id' => $top->id]);

    expect($second->level())->toBe(2);

    expect(fn () => MenuItem::factory()->footer()->create(['parent_id' => $second->id]))
        ->toThrow(ValidationException::class, 'Menü en fazla 2 seviye olabilir.');

    Livewire::actingAs(userWithRole('editor'))->test(CreateMenuItem::class)
        ->fillForm(validMenuData(['location' => 'footer', 'parent_id' => $second->id, 'label' => 'Torun']))
        ->call('create')
        ->assertHasFormErrors(['parent_id']);

    // Moving a parent that already has a child below the second level is rejected as well.
    $other = MenuItem::factory()->footer()->create();
    MenuItem::factory()->footer()->create(['parent_id' => $other->id]);

    expect(fn () => $other->update(['parent_id' => $top->id]))->toThrow(ValidationException::class);

    // The header keeps three levels.
    $headerTop = MenuItem::factory()->create();
    $headerSecond = MenuItem::factory()->create(['parent_id' => $headerTop->id]);

    expect(MenuItem::factory()->create(['parent_id' => $headerSecond->id])->level())->toBe(3)
        ->and(MenuItem::query()->where('location', MenuLocation::Footer)->count())->toBe(4);
});

it('offers only first level footer items as parents', function () {
    $top = MenuItem::factory()->footer()->create(['label' => 'Hakkımızda']);
    MenuItem::factory()->footer()->create(['label' => 'Biz Kimiz', 'parent_id' => $top->id]);

    expect(MenuItemForm::parentOptions('footer', null))->toBe([$top->id => 'Hakkımızda']);
});

it('saves a description from the panel form', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateMenuItem::class)
        ->fillForm(validMenuData(['description' => 'Derneğimizin tarihçesi.']))
        ->call('create')
        ->assertHasNoFormErrors();

    expect(MenuItem::query()->firstOrFail()->description)->toBe('Derneğimizin tarihçesi.');

    $item = MenuItem::query()->firstOrFail();

    Livewire::actingAs(userWithRole('editor'))->test(EditMenuItem::class, ['record' => $item->getKey()])
        ->fillForm(['description' => ''])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($item->fresh()->description)->toBeNull();
});

it('limits the description to 200 characters', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateMenuItem::class)
        ->fillForm(validMenuData(['description' => str_repeat('a', 201)]))
        ->call('create')
        ->assertHasFormErrors(['description' => 'max']);
});

it('rejects a description over 200 characters at the model level', function () {
    expect(fn () => MenuItem::factory()->create(['description' => str_repeat('a', 201)]))
        ->toThrow(ValidationException::class, 'Açıklama en fazla 200 karakter olabilir.');

    expect(MenuItem::factory()->create(['description' => str_repeat('ş', 200)])->description)->toHaveLength(200);
});
