<?php

use App\Enums\PageTemplate;
use App\Enums\PublishStatus;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\Page;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

function scholarshipPages(): array
{
    $scholarship = Page::factory()->create(['title' => 'Burs', 'slug' => 'burs']);
    $program = Page::factory()->create(['title' => 'Burs Programı', 'slug' => 'burs-programi', 'parent_id' => $scholarship->id]);
    $about = Page::factory()->create(['title' => 'Hakkımızda', 'slug' => 'hakkimizda']);
    $history = Page::factory()->create(['title' => 'Tarihçemiz', 'slug' => 'tarihcemiz', 'parent_id' => $about->id]);

    return [$scholarship, $program, $about, $history];
}

it('lets the scholarship committee edit a page of the scholarship section', function () {
    [, $program] = scholarshipPages();
    $user = userWithRole('burs_komisyonu', mfa: true);

    $this->actingAs($user)->get("/panel/pages/{$program->id}/edit")->assertOk();

    Livewire::actingAs($user)->test(EditPage::class, ['record' => $program->getKey()])
        ->assertSuccessful()
        ->fillForm(['title' => 'Burs Programımız', 'body' => '<p>Yeni metin.</p>'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($program->fresh()->title)->toBe('Burs Programımız')
        ->and($program->fresh()->path())->toBe('/burs/burs-programi');
});

it('forbids the scholarship committee from a page outside the scholarship section', function () {
    [, , , $history] = scholarshipPages();
    $user = userWithRole('burs_komisyonu', mfa: true);

    $this->actingAs($user)->get("/panel/pages/{$history->id}/edit")->assertForbidden();
    $this->actingAs($user)->get("/panel/pages/{$history->id}")->assertForbidden();

    Livewire::actingAs($user)->test(EditPage::class, ['record' => $history->getKey()])
        ->assertForbidden();

    expect($user->can('update', $history))->toBeFalse()
        ->and($user->can('view', $history))->toBeFalse();
});

it('lists only the scholarship tree for the scholarship committee', function () {
    [$scholarship, $program, $about, $history] = scholarshipPages();

    Livewire::actingAs(userWithRole('burs_komisyonu', mfa: true))->test(ListPages::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$scholarship, $program])
        ->assertCanNotSeeTableRecords([$about, $history]);

    Livewire::actingAs(userWithRole('editor'))->test(ListPages::class)
        ->assertCanSeeTableRecords([$scholarship, $program, $about, $history]);

    Livewire::actingAs(userWithRole('izleyici'))->test(ListPages::class)
        ->assertCanSeeTableRecords([$scholarship, $program, $about, $history]);
});

it('keeps the scholarship committee from creating, deleting or publishing pages', function () {
    [, $program] = scholarshipPages();
    $user = userWithRole('burs_komisyonu', mfa: true);

    $this->actingAs($user)->get('/panel/pages/create')->assertForbidden();

    Livewire::actingAs($user)->test(ListPages::class)->assertActionHidden('create');

    expect($user->can('create', Page::class))->toBeFalse()
        ->and($user->can('delete', $program))->toBeFalse()
        ->and($user->can('publish', $program))->toBeFalse()
        ->and($user->can('restore', $program))->toBeFalse()
        ->and($user->can('forceDelete', $program))->toBeFalse()
        ->and($user->can('forceDeleteAny', Page::class))->toBeFalse();
});

it('locks the parent, slug and template for the scholarship committee and ignores crafted values', function () {
    [$scholarship, $program, $about] = scholarshipPages();
    $user = userWithRole('burs_komisyonu', mfa: true);

    Livewire::actingAs($user)->test(EditPage::class, ['record' => $program->getKey()])
        ->assertFormFieldDisabled('parent_id')
        ->assertFormFieldDisabled('slug')
        ->assertFormFieldDisabled('template')
        ->fillForm(['title' => 'Burs Programı 2', 'parent_id' => $about->id, 'slug' => 'ele-gecirildi', 'template' => 'contact'])
        ->call('save');

    $program->refresh();

    expect($program->parent_id)->toBe($scholarship->id)
        ->and($program->slug)->toBe('burs-programi')
        ->and($program->template)->toBe(PageTemplate::Default)
        ->and($program->isInSection('burs'))->toBeTrue();
});

it('keeps the status of a draft when the scholarship committee saves it', function () {
    [, $program] = scholarshipPages();

    Livewire::actingAs(userWithRole('burs_komisyonu', mfa: true))->test(EditPage::class, ['record' => $program->getKey()])
        ->fillForm(['title' => 'Başka başlık', 'status' => 'published'])
        ->call('save');

    expect($program->fresh()->status)->toBe(PublishStatus::Draft);
});

it('does not let the editor-less committee reach the create page through the resource', function () {
    $user = userWithRole('burs_komisyonu', mfa: true);

    Livewire::actingAs($user)->test(CreatePage::class)->assertForbidden();
});

it('never lets the scholarship committee permanently delete a page', function () {
    [, $program] = scholarshipPages();
    $program->delete();

    Livewire::actingAs(userWithRole('burs_komisyonu', mfa: true))->test(ListPages::class)
        ->filterTable('trashed', 0)
        ->assertCanSeeTableRecords([$program])
        ->assertActionHidden(TestAction::make('forceDelete')->table($program));

    Livewire::actingAs(userWithRole('burs_komisyonu', mfa: true))->test(EditPage::class, ['record' => $program->getKey()])
        ->assertActionHidden('forceDelete');

    expect(Page::withTrashed()->whereKey($program->id)->exists())->toBeTrue();
});
