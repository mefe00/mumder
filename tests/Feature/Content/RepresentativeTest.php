<?php

use App\Enums\RepresentativeScope;
use App\Filament\Resources\Representatives\Pages\CreateRepresentative;
use App\Filament\Resources\Representatives\Pages\EditRepresentative;
use App\Filament\Resources\Representatives\Pages\ListRepresentatives;
use App\Models\Person;
use App\Models\Representative;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

it('opens the list for the editor and keeps it read-only for the viewer', function () {
    $representative = Representative::factory()->create();

    $this->actingAs(userWithRole('editor'))->get('/panel/representatives')->assertOk();
    $this->get('/panel/representatives/create')->assertOk();

    $viewer = userWithRole('izleyici');

    $this->actingAs($viewer)->get('/panel/representatives')->assertOk();
    $this->get('/panel/representatives/create')->assertForbidden();

    Livewire::actingAs($viewer)->test(ListRepresentatives::class)
        ->assertCanSeeTableRecords([$representative])
        ->assertActionHidden('create');
});

it('validates the required fields', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateRepresentative::class)
        ->fillForm(['scope' => null, 'location_name' => null, 'person_id' => null])
        ->call('create')
        ->assertHasFormErrors(['scope' => 'required', 'location_name' => 'required', 'person_id' => 'required']);
});

it('validates the contact email and phone', function () {
    $person = Person::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(CreateRepresentative::class)
        ->fillForm([
            'scope' => RepresentativeScope::Province->value,
            'location_name' => 'Ankara',
            'person_id' => $person->id,
            'contact_email' => 'bu-bir-eposta-degil',
            'contact_phone' => str_repeat('5', 51),
        ])
        ->call('create')
        ->assertHasFormErrors(['contact_email', 'contact_phone']);
});

it('creates a representative', function () {
    $person = Person::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(CreateRepresentative::class)
        ->fillForm([
            'scope' => RepresentativeScope::Country->value,
            'location_name' => 'Almanya',
            'person_id' => $person->id,
            'contact_phone' => '+49 30 1234567',
            'contact_email' => 'almanya@example.com',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $representative = Representative::query()->firstOrFail();

    expect($representative->scope)->toBe(RepresentativeScope::Country)
        ->and($representative->location_name)->toBe('Almanya')
        ->and($representative->scope->getLabel())->toBe('Ülke')
        ->and(RepresentativeScope::Province->getLabel())->toBe('İl');
});

it('filters by scope', function () {
    $province = Representative::factory()->create();
    $country = Representative::factory()->country()->create();

    Livewire::actingAs(userWithRole('editor'))->test(ListRepresentatives::class)
        ->assertCanSeeTableRecords([$province, $country])
        ->filterTable('scope', RepresentativeScope::Country->value)
        ->assertCanSeeTableRecords([$country])
        ->assertCanNotSeeTableRecords([$province]);
});

it('searches by location and person name', function () {
    $ankara = Representative::factory()->create(['location_name' => 'Ankara']);
    $izmir = Representative::factory()->create(['location_name' => 'İzmir']);

    Livewire::actingAs(userWithRole('editor'))->test(ListRepresentatives::class)
        ->searchTable('Ankara')
        ->assertCanSeeTableRecords([$ankara])
        ->assertCanNotSeeTableRecords([$izmir])
        ->searchTable($izmir->person->name)
        ->assertCanSeeTableRecords([$izmir])
        ->assertCanNotSeeTableRecords([$ankara]);
});

it('soft deletes, shows in the trash and restores', function () {
    $representative = Representative::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(EditRepresentative::class, ['record' => $representative->getKey()])
        ->callAction(DeleteAction::class);

    expect($representative->fresh()->trashed())->toBeTrue();

    Livewire::actingAs(userWithRole('editor'))->test(ListRepresentatives::class)
        ->assertCanNotSeeTableRecords([$representative])
        ->filterTable('trashed', 0)
        ->assertCanSeeTableRecords([$representative])
        ->callAction(TestAction::make('restore')->table($representative));

    expect($representative->fresh()->trashed())->toBeFalse();
});

it('reorders representatives', function () {
    $first = Representative::factory()->create();
    $second = Representative::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(ListRepresentatives::class)
        ->call('reorderTable', [$second->id, $first->id]);

    expect($second->fresh()->sort_order)->toBeLessThan($first->fresh()->sort_order);
});

it('still lists a representative whose person was soft deleted', function () {
    $representative = Representative::factory()->create();
    $representative->person->delete();

    Livewire::actingAs(userWithRole('editor'))->test(ListRepresentatives::class)
        ->assertCanSeeTableRecords([$representative]);
});

it('lists by scope first and then by sort order within the scope', function () {
    $country = Representative::factory()->country()->create();
    $provinceB = Representative::factory()->create();
    $provinceA = Representative::factory()->create();
    $country->update(['sort_order' => 1]);
    $provinceA->update(['sort_order' => 8]);
    $provinceB->update(['sort_order' => 9]);

    Livewire::actingAs(userWithRole('editor'))->test(ListRepresentatives::class)
        ->assertCanSeeTableRecords([$provinceA, $provinceB, $country], inOrder: true);
});
