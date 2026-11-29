<?php

use App\Filament\Resources\Alumni\Pages\CreateAlumnus;
use App\Filament\Resources\Alumni\Pages\EditAlumnus;
use App\Filament\Resources\Alumni\Pages\ListAlumni;
use App\Filament\Resources\People\Pages\ListPeople;
use App\Models\AlumniStory;
use App\Models\Alumnus;
use App\Models\Person;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('lets the editor manage and the viewer only read alumni', function () {
    $alumnus = Alumnus::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(ListAlumni::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$alumnus])
        ->assertActionVisible('create');

    $viewer = userWithRole('izleyici');
    Livewire::actingAs($viewer)->test(ListAlumni::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$alumnus])
        ->assertActionHidden('create');

    $this->actingAs($viewer)->get('/panel/alumni')->assertOk();
    $this->actingAs($viewer)->get('/panel/alumni/create')->assertForbidden();
    $this->actingAs($viewer)->get("/panel/alumni/{$alumnus->id}/edit")->assertForbidden();
});

it('requires a person', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateAlumnus::class)
        ->fillForm(['person_id' => null, 'faculty' => 'Hukuk'])
        ->call('create')
        ->assertHasFormErrors(['person_id' => 'required']);
});

it('creates an alumnus for a person', function () {
    $person = Person::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(CreateAlumnus::class)
        ->fillForm([
            'person_id' => $person->id,
            'faculty' => 'Hukuk Fakültesi',
            'department' => 'Hukuk',
            'graduation_year' => 2010,
            'current_position' => 'Avukat',
            'is_featured' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $alumnus = Alumnus::query()->firstOrFail();

    expect($alumnus->person->is($person))->toBeTrue()
        ->and($alumnus->graduation_year)->toBe(2010)
        ->and($alumnus->is_featured)->toBeTrue()
        ->and($alumnus->faculty)->toBe('Hukuk Fakültesi');
});

it('limits the graduation year from 1900 to the current year', function () {
    $this->travelTo('2026-12-10 12:00');
    $editor = userWithRole('editor');

    foreach ([1899, 2027] as $year) {
        Livewire::actingAs($editor)->test(CreateAlumnus::class)
            ->fillForm(['person_id' => Person::factory()->create()->id, 'graduation_year' => $year])
            ->call('create')
            ->assertHasFormErrors(['graduation_year']);
    }

    foreach ([1900, 2026] as $year) {
        Livewire::actingAs($editor)->test(CreateAlumnus::class)
            ->fillForm(['person_id' => Person::factory()->create()->id, 'graduation_year' => $year])
            ->call('create')
            ->assertHasNoFormErrors();
    }

    expect(Alumnus::query()->count())->toBe(2);
});

it('cannot make the same person an alumnus twice', function () {
    $person = Person::factory()->create();
    Alumnus::factory()->create(['person_id' => $person->id]);

    expect(fn () => Alumnus::factory()->create(['person_id' => $person->id]))->toThrow(QueryException::class);

    Livewire::actingAs(userWithRole('editor'))->test(CreateAlumnus::class)
        ->fillForm(['person_id' => $person->id])
        ->call('create')
        ->assertHasFormErrors(['person_id' => 'unique']);

    expect(Alumnus::query()->count())->toBe(1);
});

it('counts a trashed alumnus when checking the same person twice', function () {
    $alumnus = Alumnus::factory()->create();
    $alumnus->delete();

    Livewire::actingAs(userWithRole('editor'))->test(CreateAlumnus::class)
        ->fillForm(['person_id' => $alumnus->person_id])
        ->call('create')
        ->assertHasFormErrors(['person_id' => 'unique']);
});

it('keeps the person when editing an alumnus', function () {
    $alumnus = Alumnus::factory()->create(['current_position' => 'Eski']);

    Livewire::actingAs(userWithRole('editor'))->test(EditAlumnus::class, ['record' => $alumnus->getKey()])
        ->fillForm(['current_position' => 'Yeni görev'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($alumnus->fresh()->current_position)->toBe('Yeni görev');
});

it('creates a person on the fly only with the people.create permission', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateAlumnus::class)
        ->callAction(TestAction::make('createOption')->schemaComponent('person_id'), ['name' => 'Hızlı Kişi'])
        ->assertHasNoFormErrors();

    expect(Person::query()->where('name', 'Hızlı Kişi')->exists())->toBeTrue();

    $this->seed(RolesSeeder::class);
    $user = User::factory()->create();
    $user->givePermissionTo(['alumni.view_any', 'alumni.view', 'alumni.create']);

    $component = Livewire::actingAs($user)->test(CreateAlumnus::class);

    $component->assertActionHidden(TestAction::make('createOption')->schemaComponent('person_id'));

    expect($user->can('create', Person::class))->toBeFalse();

    expect(Person::query()->where('name', 'Yetkisiz Kişi')->exists())->toBeFalse();
});

it('requires a name for a person created on the fly', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateAlumnus::class)
        ->callAction(TestAction::make('createOption')->schemaComponent('person_id'), ['name' => null])
        ->assertHasFormErrors(['name' => 'required']);
});

it('returns featured alumni in sort order from featured()', function () {
    $second = Alumnus::factory()->create(['is_featured' => true, 'sort_order' => 20]);
    $first = Alumnus::factory()->create(['is_featured' => true, 'sort_order' => 10]);
    Alumnus::factory()->create(['is_featured' => false, 'sort_order' => 1]);

    expect(Alumnus::featured()->pluck('id')->all())->toBe([$first->id, $second->id]);
});

it('shows the photo of the person and falls back to the original', function () {
    Storage::fake('public');
    Storage::fake('local');
    $alumnus = Alumnus::factory()->create();

    $path = sys_get_temp_dir().'/alumnus-'.uniqid().'.png';
    imagepng(imagecreatetruecolor(64, 48), $path);
    $alumnus->person->addMedia($path)->toMediaCollection('photo');

    Livewire::actingAs(userWithRole('editor'))->test(ListAlumni::class)
        ->assertCanSeeTableRecords([$alumnus])
        ->assertTableColumnStateSet('photo', $alumnus->person->photoUrl('480'), $alumnus);

    expect($alumnus->person->photoUrl('480'))->not->toBeNull();
});

it('searches by person name and filters by faculty and featured', function () {
    $law = Alumnus::factory()->create(['faculty' => 'Hukuk', 'is_featured' => true, 'person_id' => Person::factory()->create(['name' => 'Zeynep Aydın'])->id]);
    $medicine = Alumnus::factory()->create(['faculty' => 'Tıp', 'is_featured' => false]);

    $component = Livewire::actingAs(userWithRole('editor'))->test(ListAlumni::class);

    $component->searchTable('Zeynep')
        ->assertCanSeeTableRecords([$law])
        ->assertCanNotSeeTableRecords([$medicine])
        ->searchTable('');

    $component->filterTable('faculty', 'Tıp')
        ->assertCanSeeTableRecords([$medicine])
        ->assertCanNotSeeTableRecords([$law]);

    $component->removeTableFilter('faculty')->filterTable('is_featured', true)
        ->assertCanSeeTableRecords([$law])
        ->assertCanNotSeeTableRecords([$medicine]);
});

it('puts new alumni at the end and reorders them', function () {
    $first = Alumnus::factory()->create();
    $second = Alumnus::factory()->create();

    expect($second->sort_order)->toBeGreaterThan($first->sort_order);

    Livewire::actingAs(userWithRole('editor'))->test(ListAlumni::class)
        ->call('reorderTable', [$second->id, $first->id]);

    expect($second->fresh()->sort_order)->toBeLessThan($first->fresh()->sort_order);
});

it('moves an alumnus to the trash and restores', function () {
    $alumnus = Alumnus::factory()->create();
    $editor = userWithRole('editor');

    Livewire::actingAs($editor)->test(EditAlumnus::class, ['record' => $alumnus->getKey()])
        ->callAction(DeleteAction::class);

    expect($alumnus->fresh()->trashed())->toBeTrue();

    Livewire::actingAs($editor)->test(ListAlumni::class)
        ->assertCanNotSeeTableRecords([$alumnus])
        ->filterTable('trashed', 0)
        ->assertCanSeeTableRecords([$alumnus])
        ->callAction(TestAction::make('restore')->table($alumnus));

    expect($alumnus->fresh()->trashed())->toBeFalse();
});

it('refuses to force delete an alumnus that has stories', function () {
    $alumnus = Alumnus::factory()->create();
    $story = AlumniStory::factory()->create(['alumni_id' => $alumnus->id]);
    $story->delete();
    $alumnus->delete();

    Livewire::actingAs(userWithRole('editor'))->test(ListAlumni::class)
        ->filterTable('trashed', 0)
        ->callAction(TestAction::make('forceDelete')->table($alumnus))
        ->assertNotified('Kalıcı silme yapılamadı');

    expect(Alumnus::withTrashed()->whereKey($alumnus->id)->exists())->toBeTrue();
});

it('blocks bulk force delete when a selected alumnus has stories and deletes the free ones otherwise', function () {
    $withStory = Alumnus::factory()->create();
    AlumniStory::factory()->create(['alumni_id' => $withStory->id]);
    $free = Alumnus::factory()->create();
    $withStory->delete();
    $free->delete();

    Livewire::actingAs(userWithRole('editor'))->test(ListAlumni::class)
        ->filterTable('trashed', 0)
        ->selectTableRecords([$withStory->id, $free->id])
        ->callAction(TestAction::make('forceDelete')->table()->bulk())
        ->assertNotified('Kalıcı silme yapılamadı');

    expect(Alumnus::withTrashed()->count())->toBe(2);

    Livewire::actingAs(userWithRole('editor'))->test(ListAlumni::class)
        ->filterTable('trashed', 0)
        ->selectTableRecords([$free->id])
        ->callAction(TestAction::make('forceDelete')->table()->bulk());

    expect(Alumnus::withTrashed()->whereKey($free->id)->exists())->toBeFalse();
});

it('force deletes an alumnus without stories', function () {
    $alumnus = Alumnus::factory()->create();
    $alumnus->delete();

    Livewire::actingAs(userWithRole('editor'))->test(ListAlumni::class)
        ->filterTable('trashed', 0)
        ->callAction(TestAction::make('forceDelete')->table($alumnus));

    expect(Alumnus::withTrashed()->whereKey($alumnus->id)->exists())->toBeFalse();
});

it('keeps a person that is an alumnus from being force deleted', function () {
    $alumnus = Alumnus::factory()->create();
    $person = $alumnus->person;

    expect($person->isReferenced())->toBeTrue();

    $alumnus->delete();
    $person->delete();

    expect($person->fresh()->isReferenced())->toBeTrue()
        ->and(fn () => $person->forceDelete())->toThrow(QueryException::class);

    Livewire::actingAs(userWithRole('editor'))->test(ListPeople::class)
        ->filterTable('trashed', 0)
        ->callAction(TestAction::make('forceDelete')->table($person))
        ->assertNotified('Kalıcı silme yapılamadı');

    expect(Person::withTrashed()->whereKey($person->id)->exists())->toBeTrue();
});
