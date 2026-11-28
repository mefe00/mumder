<?php

use App\Filament\Resources\Stats\Pages\CreateStat;
use App\Filament\Resources\Stats\Pages\EditStat;
use App\Filament\Resources\Stats\Pages\ListStats;
use App\Models\Stat;
use Filament\Actions\DeleteAction;
use Livewire\Livewire;

function validStatData(array $overrides = []): array
{
    return [
        'label' => 'Burs alan öğrenci',
        'value' => '1.250',
        'suffix' => '+',
        ...$overrides,
    ];
}

it('lets the editor manage and the viewer only read stats', function () {
    $stat = Stat::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(ListStats::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$stat])
        ->assertActionVisible('create');

    $viewer = userWithRole('izleyici');
    Livewire::actingAs($viewer)->test(ListStats::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$stat])
        ->assertActionHidden('create');

    $this->actingAs($viewer)->get('/panel/stats/create')->assertForbidden();
    $this->actingAs($viewer)->get("/panel/stats/{$stat->id}/edit")->assertForbidden();
    $this->actingAs($viewer)->get("/panel/stats/{$stat->id}")->assertOk();
});

it('validates the required stat fields', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateStat::class)
        ->fillForm(['label' => null, 'value' => null])
        ->call('create')
        ->assertHasFormErrors(['label' => 'required', 'value' => 'required']);
});

it('limits label, value and suffix lengths', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateStat::class)
        ->fillForm(validStatData(['label' => str_repeat('a', 81), 'value' => str_repeat('1', 21), 'suffix' => str_repeat('+', 11)]))
        ->call('create')
        ->assertHasFormErrors(['label' => 'max', 'value' => 'max', 'suffix' => 'max']);
});

it('keeps the formatted value as text', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateStat::class)
        ->fillForm(validStatData())
        ->call('create')
        ->assertHasNoFormErrors();

    $stat = Stat::query()->firstOrFail();

    expect($stat->value)->toBe('1.250')
        ->and($stat->suffix)->toBe('+');

    Livewire::actingAs(userWithRole('editor'))->test(ListStats::class)
        ->assertTableColumnStateSet('value', '1.250+', $stat);
});

it('puts new stats at the end and reorders them', function () {
    $first = Stat::factory()->create();
    $second = Stat::factory()->create();

    expect($second->sort_order)->toBeGreaterThan($first->sort_order);

    Livewire::actingAs(userWithRole('editor'))->test(ListStats::class)
        ->call('reorderTable', [$second->id, $first->id]);

    expect($second->fresh()->sort_order)->toBeLessThan($first->fresh()->sort_order);

    Livewire::actingAs(userWithRole('izleyici'))->test(ListStats::class)
        ->call('reorderTable', [$first->id, $second->id]);

    expect($second->fresh()->sort_order)->toBeLessThan($first->fresh()->sort_order);
});

it('deletes a stat permanently', function () {
    $stat = Stat::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(EditStat::class, ['record' => $stat->getKey()])
        ->callAction(DeleteAction::class);

    expect(Stat::query()->count())->toBe(0);
});
