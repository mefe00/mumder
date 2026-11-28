<?php

use App\Filament\Resources\Boards\Pages\EditBoard;
use App\Filament\Resources\Boards\Pages\ListBoards;
use App\Filament\Resources\Boards\RelationManagers\MembersRelationManager;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Filament\Resources\Representatives\Pages\ListRepresentatives;
use App\Filament\Resources\Services\Pages\ListServices;
use App\Filament\Resources\Stats\Pages\ListStats;
use App\Models\Board;
use App\Models\BoardMember;
use App\Models\Project;
use App\Models\Representative;
use App\Models\Service;
use App\Models\Stat;
use App\Policies\FaqPolicy;
use App\Policies\ResourcePolicy;
use App\Policies\ServicePolicy;
use App\Policies\StatPolicy;
use Livewire\Livewire;

/**
 * Filament authorizes drag-and-drop ordering with the policy's "reorder" ability and allows it
 * when the policy has no such method, so the viewer must be refused by the policy itself.
 */
dataset('reorderable resources', [
    'boards' => [ListBoards::class, Board::class],
    'representatives' => [ListRepresentatives::class, Representative::class],
    'projects' => [ListProjects::class, Project::class],
    'services' => [ListServices::class, Service::class],
    'stats' => [ListStats::class, Stat::class],
]);

function sortOrderOf(string $model): array
{
    return $model::query()->orderBy('id')->pluck('sort_order', 'id')->all();
}

it('keeps the viewer from reordering', function (string $page, string $model) {
    $records = $model::factory()->count(3)->sequence(
        ['sort_order' => 1], ['sort_order' => 2], ['sort_order' => 3],
    )->create();
    $before = sortOrderOf($model);

    Livewire::actingAs(userWithRole('izleyici', mfa: true))->test($page)
        ->assertTableActionDoesNotExist('reorder')
        ->call('reorderTable', $records->pluck('id')->reverse()->values()->all());

    expect(sortOrderOf($model))->toBe($before);
})->with('reorderable resources');

it('lets the editor reorder', function (string $page, string $model) {
    $records = $model::factory()->count(3)->sequence(
        ['sort_order' => 1], ['sort_order' => 2], ['sort_order' => 3],
    )->create();
    $before = sortOrderOf($model);

    Livewire::actingAs(userWithRole('editor', mfa: true))->test($page)
        ->call('reorderTable', $records->pluck('id')->reverse()->values()->all());

    expect(sortOrderOf($model))->not->toBe($before);
})->with('reorderable resources');

it('derives the reorder ability from the update permission', function () {
    $viewer = userWithRole('izleyici');
    $editor = userWithRole('editor');

    expect($viewer->can('reorder', Board::class))->toBeFalse()
        ->and($editor->can('reorder', Board::class))->toBeTrue();
});

it('declares reorder once on the base policy', function () {
    expect(method_exists(ResourcePolicy::class, 'reorder'))->toBeTrue()
        ->and((new ReflectionMethod(StatPolicy::class, 'reorder'))->getDeclaringClass()->getName())->toBe(ResourcePolicy::class)
        ->and((new ReflectionMethod(ServicePolicy::class, 'reorder'))->getDeclaringClass()->getName())->toBe(ResourcePolicy::class)
        ->and((new ReflectionMethod(FaqPolicy::class, 'reorder'))->getDeclaringClass()->getName())->toBe(FaqPolicy::class);
});

it('applies the reorder ability to board members too', function (string $role, bool $changes) {
    $board = Board::factory()->create();
    $members = BoardMember::factory()->count(3)->sequence(
        ['sort_order' => 1], ['sort_order' => 2], ['sort_order' => 3],
    )->create(['board_id' => $board->id]);
    $before = sortOrderOf(BoardMember::class);

    Livewire::actingAs(userWithRole($role, mfa: true))
        ->test(MembersRelationManager::class, ['ownerRecord' => $board, 'pageClass' => EditBoard::class])
        ->call('reorderTable', $members->pluck('id')->reverse()->values()->all());

    expect(sortOrderOf(BoardMember::class) !== $before)->toBe($changes);
})->with([['izleyici', false], ['editor', true]]);
