<?php

use App\Enums\BoardType;
use App\Enums\PageTemplate;
use App\Filament\Resources\Boards\Pages\CreateBoard;
use App\Filament\Resources\Boards\Pages\EditBoard;
use App\Filament\Resources\Boards\Pages\ListBoards;
use App\Filament\Resources\Boards\RelationManagers\MembersRelationManager;
use App\Models\Board;
use App\Models\BoardMember;
use App\Models\Page;
use App\Models\Person;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

afterEach(fn () => Carbon::setTestNow());

it('opens the list for the editor and keeps it read-only for the viewer', function () {
    $board = Board::factory()->create();

    $this->actingAs(userWithRole('editor'))->get('/panel/boards')->assertOk();
    $this->get('/panel/boards/create')->assertOk();

    $viewer = userWithRole('izleyici');

    $this->actingAs($viewer)->get('/panel/boards')->assertOk();
    $this->get('/panel/boards/create')->assertForbidden();

    Livewire::actingAs($viewer)->test(ListBoards::class)
        ->assertCanSeeTableRecords([$board])
        ->assertActionHidden('create');
});

it('validates the required fields', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateBoard::class)
        ->fillForm(['type' => null, 'name' => null])
        ->call('create')
        ->assertHasFormErrors(['type' => 'required', 'name' => 'required']);
});

it('creates a board with a generated slug and sanitised description', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateBoard::class)
        ->fillForm([
            'type' => BoardType::Commission->value,
            'name' => 'Çevre Komisyonu',
            'description' => '<p>Açıklama</p><script>alert(1)</script>',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $board = Board::query()->firstOrFail();

    expect($board->slug)->toBe('cevre-komisyonu')
        ->and($board->type)->toBe(BoardType::Commission)
        ->and($board->description)->not->toContain('script');
});

it('labels the types in Turkish', function () {
    expect(BoardType::Board->getLabel())->toBe('Kurul')
        ->and(BoardType::Commission->getLabel())->toBe('Komisyon')
        ->and(BoardType::List->getLabel())->toBe('Liste');
});

it('filters by type and shows the current member count', function () {
    $board = Board::factory()->create(['type' => BoardType::Board]);
    $commission = Board::factory()->create(['type' => BoardType::Commission]);
    BoardMember::factory()->count(2)->create(['board_id' => $board->id]);
    BoardMember::factory()->term(2000, 2005)->create(['board_id' => $board->id]);

    Livewire::actingAs(userWithRole('editor'))->test(ListBoards::class)
        ->assertTableColumnStateSet('current_members_count', 2, $board)
        ->filterTable('type', BoardType::Commission->value)
        ->assertCanSeeTableRecords([$commission])
        ->assertCanNotSeeTableRecords([$board]);
});

it('soft deletes, shows in the trash and restores', function () {
    $board = Board::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(EditBoard::class, ['record' => $board->getKey()])
        ->callAction(DeleteAction::class);

    expect($board->fresh()->trashed())->toBeTrue();

    Livewire::actingAs(userWithRole('editor'))->test(ListBoards::class)
        ->assertCanNotSeeTableRecords([$board])
        ->filterTable('trashed', 0)
        ->assertCanSeeTableRecords([$board])
        ->callAction(TestAction::make('restore')->table($board));

    expect($board->fresh()->trashed())->toBeFalse();
});

it('puts new boards at the end and reorders them', function () {
    $first = Board::factory()->create();
    $second = Board::factory()->create();

    expect($second->sort_order)->toBeGreaterThan($first->sort_order);

    Livewire::actingAs(userWithRole('editor'))->test(ListBoards::class)
        ->call('reorderTable', [$second->id, $first->id]);

    expect($second->fresh()->sort_order)->toBeLessThan($first->fresh()->sort_order);
});

it('lists only current members: no end year or an end year not before this year', function () {
    Carbon::setTestNow(Carbon::parse('2026-06-15 12:00', 'Europe/Istanbul'));

    $board = Board::factory()->create();
    $open = BoardMember::factory()->create(['board_id' => $board->id]);
    $thisYear = BoardMember::factory()->term(2022, 2026)->create(['board_id' => $board->id]);
    $future = BoardMember::factory()->term(2024, 2028)->create(['board_id' => $board->id]);
    $past = BoardMember::factory()->term(2018, 2025)->create(['board_id' => $board->id]);

    $ids = $board->currentMembers()->pluck('id')->all();

    expect($ids)->toEqualCanonicalizing([$open->id, $thisYear->id, $future->id])
        ->and($ids)->not->toContain($past->id);
});

it('returns former chairs as one row per term, latest first, without the sitting chair', function () {
    $board = Board::factory()->create(['name' => 'Yönetim Kurulu', 'slug' => 'yonetim-kurulu']);
    $twice = Person::factory()->create();
    $once = Person::factory()->create();
    $sitting = Person::factory()->create();

    $early = BoardMember::factory()->chair()->term(1994, 1996)->create(['board_id' => $board->id, 'person_id' => $twice->id]);
    $later = BoardMember::factory()->chair()->term(1999, 2003)->create(['board_id' => $board->id, 'person_id' => $twice->id]);
    $middle = BoardMember::factory()->chair()->term(1996, 1999)->create(['board_id' => $board->id, 'person_id' => $once->id]);
    BoardMember::factory()->chair()->term(2023, null)->create(['board_id' => $board->id, 'person_id' => $sitting->id]);
    BoardMember::factory()->term(1990, 1993)->create(['board_id' => $board->id]); // ended, but not a chair

    $chairs = $board->formerChairs()->get();

    expect($chairs)->toHaveCount(3)
        ->and($chairs->pluck('id')->all())->toBe([$later->id, $middle->id, $early->id])
        ->and($chairs->where('person_id', $twice->id))->toHaveCount(2);
});

it('keeps a chair whose term has not ended yet out of former chairs', function () {
    Carbon::setTestNow(Carbon::parse('2026-06-15 12:00', 'Europe/Istanbul'));

    $board = Board::factory()->create();
    $future = BoardMember::factory()->chair()->term(2024, 2028)->create(['board_id' => $board->id]);
    $thisYear = BoardMember::factory()->chair()->term(2022, 2026)->create(['board_id' => $board->id]);
    $past = BoardMember::factory()->chair()->term(2018, 2025)->create(['board_id' => $board->id]);

    expect($board->formerChairs()->pluck('id')->all())->toBe([$past->id])
        ->and($board->currentMembers()->pluck('id')->all())->toEqualCanonicalizing([$future->id, $thisYear->id]);
});

it('rejects a term that ends before it starts at model level', function () {
    $member = BoardMember::factory()->make(['term_start' => 2010, 'term_end' => 2005]);

    expect(fn () => $member->save())->toThrow(ValidationException::class);
    expect(BoardMember::query()->count())->toBe(0);

    $valid = BoardMember::factory()->create(['term_start' => 2010, 'term_end' => 2010]);
    expect(fn () => $valid->update(['term_end' => 2001]))->toThrow(ValidationException::class);
    expect($valid->fresh()->term_end)->toBe(2010);
});

it('manages members through the relation manager and rejects an inverted term', function () {
    $board = Board::factory()->create();
    $person = Person::factory()->create();
    $editor = userWithRole('editor');

    $manager = fn () => Livewire::actingAs($editor)->test(MembersRelationManager::class, [
        'ownerRecord' => $board,
        'pageClass' => EditBoard::class,
    ]);

    $manager()
        ->callAction(TestAction::make('create')->table(), [
            'person_id' => $person->id, 'role' => 'Başkan', 'is_chair' => true, 'term_start' => 2010, 'term_end' => 2005,
        ])
        ->assertHasFormErrors(['term_end']);

    $manager()
        ->callAction(TestAction::make('create')->table(), [
            'person_id' => $person->id, 'role' => 'Başkan', 'is_chair' => true, 'term_start' => 2005, 'term_end' => 2010,
        ])
        ->assertHasNoFormErrors();

    $manager()->assertCanSeeTableRecords($board->members()->get());

    expect($board->members()->count())->toBe(1)
        ->and($board->members()->first()->is_chair)->toBeTrue();
});

it('requires a person and a role for a member', function () {
    $board = Board::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(MembersRelationManager::class, [
        'ownerRecord' => $board,
        'pageClass' => EditBoard::class,
    ])
        ->callAction(TestAction::make('create')->table(), ['person_id' => null, 'role' => null])
        ->assertHasFormErrors(['person_id' => 'required', 'role' => 'required']);
});

it('cascades membership removal when a board is hard deleted', function () {
    $board = Board::factory()->create();
    BoardMember::factory()->create(['board_id' => $board->id]);

    $board->forceDelete();

    expect(BoardMember::query()->count())->toBe(0);
});

it('keeps showing the name of a trashed person when editing a membership', function () {
    $board = Board::factory()->create();
    $person = Person::factory()->create(['name' => 'Silinmiş Kişi']);
    $member = BoardMember::factory()->create(['board_id' => $board->id, 'person_id' => $person->id]);
    $person->delete();

    Livewire::actingAs(userWithRole('editor'))->test(MembersRelationManager::class, [
        'ownerRecord' => $board,
        'pageClass' => EditBoard::class,
    ])
        ->mountAction(TestAction::make('edit')->table($member))
        ->assertSchemaComponentExists('person_id', 'mountedActionSchema0', fn ($field) => $field->getOptionLabel() === 'Silinmiş Kişi');
});

it('refuses to force-delete a board that has members', function () {
    $board = Board::factory()->create();
    BoardMember::factory()->create(['board_id' => $board->id]);
    $board->delete();

    $editor = userWithRole('editor');

    Livewire::actingAs($editor)->test(ListBoards::class)
        ->filterTable('trashed', 0)
        ->callAction(TestAction::make('forceDelete')->table($board))
        ->assertNotified('Kalıcı silme yapılamadı');

    Livewire::actingAs($editor)->test(EditBoard::class, ['record' => $board->getKey()])
        ->callAction('forceDelete')
        ->assertNotified('Kalıcı silme yapılamadı');

    expect(Board::withTrashed()->whereKey($board->id)->exists())->toBeTrue()
        ->and(BoardMember::query()->where('board_id', $board->id)->count())->toBe(1);
});

it('refuses to force-delete a board that a page is bound to', function () {
    $board = Board::factory()->create();
    Page::factory()->create(['template' => PageTemplate::Board, 'template_options' => ['board_id' => $board->id]]);
    $board->delete();

    Livewire::actingAs(userWithRole('editor'))->test(EditBoard::class, ['record' => $board->getKey()])
        ->callAction('forceDelete')
        ->assertNotified('Kalıcı silme yapılamadı');

    expect(Board::withTrashed()->whereKey($board->id)->exists())->toBeTrue();
});

it('blocks bulk force delete when any selected board is in use, and deletes unused ones', function () {
    $used = Board::factory()->create();
    BoardMember::factory()->create(['board_id' => $used->id]);
    $free = Board::factory()->create();
    $used->delete();
    $free->delete();

    $editor = userWithRole('editor');

    Livewire::actingAs($editor)->test(ListBoards::class)
        ->filterTable('trashed', 0)
        ->selectTableRecords([$used->id, $free->id])
        ->callAction(TestAction::make('forceDelete')->table()->bulk())
        ->assertNotified('Kalıcı silme yapılamadı');

    expect(Board::withTrashed()->count())->toBe(2);

    Livewire::actingAs($editor)->test(ListBoards::class)
        ->filterTable('trashed', 0)
        ->selectTableRecords([$free->id])
        ->callAction(TestAction::make('forceDelete')->table()->bulk());

    expect(Board::withTrashed()->whereKey($free->id)->exists())->toBeFalse();
});
