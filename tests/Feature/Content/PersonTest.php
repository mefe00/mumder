<?php

use App\Filament\Resources\People\Pages\CreatePerson;
use App\Filament\Resources\People\Pages\EditPerson;
use App\Filament\Resources\People\Pages\ListPeople;
use App\Filament\Resources\People\RelationManagers\MembershipsRelationManager;
use App\Models\Board;
use App\Models\BoardMember;
use App\Models\Person;
use App\Models\Representative;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\MediaLibrary\Conversions\Jobs\PerformConversionsJob;

function personPhoto(Person $person): void
{
    $path = sys_get_temp_dir().'/person-'.uniqid().'.png';
    $image = imagecreatetruecolor(64, 48);
    imagepng($image, $path);
    imagedestroy($image);

    $person->addMedia($path)->toMediaCollection('photo');

    @unlink($path);
}

it('opens the list for the editor and keeps it read-only for the viewer', function () {
    $person = Person::factory()->create();

    $this->actingAs(userWithRole('editor'))->get('/panel/people')->assertOk();
    $this->get('/panel/people/create')->assertOk();

    $viewer = userWithRole('izleyici');

    $this->actingAs($viewer)->get('/panel/people')->assertOk();
    $this->get('/panel/people/create')->assertForbidden();
    $this->get("/panel/people/{$person->id}/edit")->assertForbidden();

    Livewire::actingAs($viewer)->test(ListPeople::class)
        ->assertCanSeeTableRecords([$person])
        ->assertActionHidden('create');
});

it('validates the required fields', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreatePerson::class)
        ->fillForm(['name' => null])
        ->call('create')
        ->assertHasFormErrors(['name' => 'required']);
});

it('rejects unsafe social links and a malformed slug', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreatePerson::class)
        ->fillForm([
            'name' => 'Ayşe Yılmaz',
            'slug' => 'Geçersiz Slug',
            'linkedin_url' => 'javascript://example.com/%0Aalert(1)',
        ])
        ->call('create')
        ->assertHasFormErrors(['slug', 'linkedin_url']);
});

it('creates a person with a generated Turkish slug', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreatePerson::class)
        ->fillForm([
            'name' => 'Çağrı Öztürk',
            'title' => 'Prof. Dr.',
            'linkedin_url' => 'https://www.linkedin.com/in/cagri',
            'is_founder' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $person = Person::query()->firstOrFail();

    expect($person->slug)->toBe('cagri-ozturk')
        ->and($person->is_founder)->toBeTrue()
        ->and($person->linkedin_url)->toBe('https://www.linkedin.com/in/cagri');
});

it('strips scripts from the biography', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreatePerson::class)
        ->fillForm(['name' => 'Güvenli Kişi', 'bio' => '<p>Merhaba</p><script>alert(1)</script>'])
        ->call('create')
        ->assertHasNoFormErrors();

    $bio = Person::query()->firstOrFail()->bio;

    expect($bio)->toContain('Merhaba')
        ->and($bio)->not->toContain('<script')
        ->and($bio)->not->toContain('alert(1)');

    expect(Person::factory()->create(['bio' => '<p onclick="x()">A</p><script>b()</script>'])->bio)
        ->not->toContain('script')->not->toContain('onclick');
});

it('drops unsafe social urls at model level', function () {
    $person = Person::factory()->create(['x_url' => 'javascript:alert(1)', 'facebook_url' => 'https://facebook.com/x']);

    expect($person->x_url)->toBeNull()
        ->and($person->facebook_url)->toBe('https://facebook.com/x');
});

it('scopes founders', function () {
    $founder = Person::factory()->founder()->create();
    Person::factory()->create();

    expect(Person::founders()->pluck('id')->all())->toBe([$founder->id]);
});

it('soft deletes, shows in the trash and restores', function () {
    $person = Person::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(EditPerson::class, ['record' => $person->getKey()])
        ->callAction(DeleteAction::class);

    expect($person->fresh()->trashed())->toBeTrue();

    Livewire::actingAs(userWithRole('editor'))->test(ListPeople::class)
        ->assertCanNotSeeTableRecords([$person])
        ->filterTable('trashed', 0)
        ->assertCanSeeTableRecords([$person])
        ->callAction(TestAction::make('restore')->table($person));

    expect($person->fresh()->trashed())->toBeFalse();
});

it('counts memberships and filters by board', function () {
    $board = Board::factory()->create();
    $other = Board::factory()->create();
    $member = Person::factory()->create();
    $outsider = Person::factory()->create();

    BoardMember::factory()->count(2)->create(['person_id' => $member->id, 'board_id' => $board->id]);
    BoardMember::factory()->create(['person_id' => $outsider->id, 'board_id' => $other->id]);

    Livewire::actingAs(userWithRole('editor'))->test(ListPeople::class)
        ->assertTableColumnStateSet('memberships_count', 2, $member)
        ->filterTable('board', $board->id)
        ->assertCanSeeTableRecords([$member])
        ->assertCanNotSeeTableRecords([$outsider]);
});

it('filters people without a photo', function () {
    Storage::fake('public');
    Storage::fake('local');
    $withPhoto = Person::factory()->create();
    personPhoto($withPhoto);
    $without = Person::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(ListPeople::class)
        ->filterTable('without_photo', true)
        ->assertCanSeeTableRecords([$without])
        ->assertCanNotSeeTableRecords([$withPhoto]);
});

it('filters people with an empty biography', function () {
    $empty = [
        Person::factory()->create(['bio' => null]),
        Person::factory()->create(['bio' => '']),
        Person::factory()->create(['bio' => '<p></p>']),
        Person::factory()->create(['bio' => "<p>&nbsp;</p>\n<p> </p>"]),
    ];
    $filled = Person::factory()->create(['bio' => '<p>Hayat hikayesi</p>']);

    Livewire::actingAs(userWithRole('editor'))->test(ListPeople::class)
        ->filterTable('empty_bio', true)
        ->assertCanSeeTableRecords($empty)
        ->assertCanNotSeeTableRecords([$filled]);
});

it('falls back to the original photo while WebP conversions are not generated', function () {
    Storage::fake('public');
    Storage::fake('local');
    Queue::fake();
    config(['media-library.queue_conversions_by_default' => true]);

    $person = Person::factory()->create();
    personPhoto($person);

    Queue::assertPushed(PerformConversionsJob::class);

    $media = $person->getFirstMedia('photo');
    $original = $media->getUrl();

    expect($media->fresh()->hasGeneratedConversion('960'))->toBeFalse()
        ->and($person->photoUrl())->toBe($original)
        ->and($person->photoUrl('1440'))->toBe($original)
        ->and(Person::factory()->create()->photoUrl())->toBeNull();
});

it('generates WebP conversions for the photo and keeps a single photo', function () {
    Storage::fake('public');
    Storage::fake('local');

    $person = Person::factory()->create();
    personPhoto($person);
    personPhoto($person);

    $media = $person->getFirstMedia('photo');

    expect($person->media()->where('collection_name', 'photo')->count())->toBe(1)
        ->and($media->hasGeneratedConversion('960'))->toBeTrue()
        ->and($person->photoUrl())->toEndWith('-960.webp');
});

it('refuses to hard delete a person with memberships at the database level', function () {
    $person = Person::factory()->create();
    BoardMember::factory()->create(['person_id' => $person->id]);

    expect(fn () => $person->forceDelete())->toThrow(QueryException::class);
    expect(Person::withTrashed()->whereKey($person->id)->exists())->toBeTrue();
});

it('shows a clear error instead of crashing when force deleting a person with memberships', function () {
    $person = Person::factory()->create();
    BoardMember::factory()->create(['person_id' => $person->id]);
    $person->delete();

    Livewire::actingAs(userWithRole('editor'))->test(ListPeople::class)
        ->filterTable('trashed', 0)
        ->callAction(TestAction::make('forceDelete')->table($person))
        ->assertNotified('Kalıcı silme yapılamadı');

    expect(Person::withTrashed()->whereKey($person->id)->exists())->toBeTrue();
});

it('shows a clear error when force deleting a person who represents a place', function () {
    $person = Person::factory()->create();
    Representative::factory()->create(['person_id' => $person->id]);
    $person->delete();

    Livewire::actingAs(userWithRole('editor'))->test(EditPerson::class, ['record' => $person->getKey()])
        ->callAction('forceDelete')
        ->assertNotified('Kalıcı silme yapılamadı');

    expect(Person::withTrashed()->whereKey($person->id)->exists())->toBeTrue();
});

it('blocks bulk force delete when any selected person is referenced, and deletes unreferenced ones otherwise', function () {
    $referenced = Person::factory()->create();
    BoardMember::factory()->create(['person_id' => $referenced->id]);
    $free = Person::factory()->create();
    $referenced->delete();
    $free->delete();

    Livewire::actingAs(userWithRole('editor'))->test(ListPeople::class)
        ->filterTable('trashed', 0)
        ->selectTableRecords([$referenced->id, $free->id])
        ->callAction(TestAction::make('forceDelete')->table()->bulk())
        ->assertNotified('Kalıcı silme yapılamadı');

    expect(Person::withTrashed()->count())->toBe(2);

    Livewire::actingAs(userWithRole('editor'))->test(ListPeople::class)
        ->filterTable('trashed', 0)
        ->selectTableRecords([$free->id])
        ->callAction(TestAction::make('forceDelete')->table()->bulk());

    expect(Person::withTrashed()->whereKey($free->id)->exists())->toBeFalse();
});

it('allows a person with memberships to be soft deleted', function () {
    $person = Person::factory()->create();
    BoardMember::factory()->create(['person_id' => $person->id]);

    $person->delete();

    expect($person->fresh()->trashed())->toBeTrue()
        ->and($person->memberships()->count())->toBe(1);
});

it('manages memberships through the relation manager and rejects an inverted term', function () {
    $person = Person::factory()->create();
    $board = Board::factory()->create();
    $editor = userWithRole('editor');

    $manager = fn () => Livewire::actingAs($editor)->test(MembershipsRelationManager::class, [
        'ownerRecord' => $person,
        'pageClass' => EditPerson::class,
    ]);

    $manager()
        ->callAction(TestAction::make('create')->table(), [
            'board_id' => $board->id, 'role' => 'Sayman', 'term_start' => 2010, 'term_end' => 2005,
        ])
        ->assertHasFormErrors(['term_end']);

    $manager()
        ->callAction(TestAction::make('create')->table(), [
            'board_id' => $board->id, 'role' => 'Sayman', 'is_chair' => false, 'term_start' => 2010, 'term_end' => 2012,
        ])
        ->assertHasNoFormErrors();

    expect($person->memberships()->count())->toBe(1)
        ->and($person->memberships()->first()->role)->toBe('Sayman');
});
