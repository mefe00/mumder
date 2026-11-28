<?php

use App\Filament\Resources\ScholarshipPeriods\Pages\CreateScholarshipPeriod;
use App\Filament\Resources\ScholarshipPeriods\Pages\EditScholarshipPeriod;
use App\Filament\Resources\ScholarshipPeriods\Pages\ListScholarshipPeriods;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipPeriod;
use Filament\Actions\Testing\TestAction;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

function periodAdmin()
{
    return userWithRole('super_admin', mfa: true);
}

it('rejects a period that overlaps another one', function () {
    ScholarshipPeriod::factory()->create(['opens_at' => '2027-01-01 00:00:00', 'closes_at' => '2027-02-01 00:00:00']);

    foreach ([
        ['2026-12-15 00:00:00', '2027-01-10 00:00:00'],
        ['2027-01-20 00:00:00', '2027-03-01 00:00:00'],
        ['2027-01-05 00:00:00', '2027-01-06 00:00:00'],
        ['2026-12-01 00:00:00', '2027-03-01 00:00:00'],
    ] as [$opens, $closes]) {
        expect(fn () => ScholarshipPeriod::factory()->create(['opens_at' => $opens, 'closes_at' => $closes]))
            ->toThrow(ValidationException::class);
    }

    expect(ScholarshipPeriod::query()->count())->toBe(1);
});

it('allows periods that merely touch, and lets a period be edited without clashing with itself', function () {
    $first = ScholarshipPeriod::factory()->create(['opens_at' => '2027-01-01 00:00:00', 'closes_at' => '2027-02-01 00:00:00']);
    ScholarshipPeriod::factory()->create(['opens_at' => '2027-02-01 00:00:00', 'closes_at' => '2027-03-01 00:00:00']);

    $first->update(['title' => 'Yeni başlık']);

    expect(ScholarshipPeriod::query()->count())->toBe(2)->and($first->fresh()->title)->toBe('Yeni başlık');
});

it('rejects a period that closes before it opens', function () {
    expect(fn () => ScholarshipPeriod::factory()->create(['opens_at' => '2027-02-01 00:00:00', 'closes_at' => '2027-02-01 00:00:00']))
        ->toThrow(ValidationException::class);
});

it('returns the current period only between opening (inclusive) and closing (exclusive)', function () {
    $period = ScholarshipPeriod::factory()->create([
        'opens_at' => '2027-03-01 09:00:00', 'closes_at' => '2027-03-31 18:00:00',
    ]);

    $this->travelTo('2027-03-01 08:59:59');
    expect(ScholarshipPeriod::current())->toBeNull()->and($period->isOpen())->toBeFalse();

    $this->travelTo('2027-03-01 09:00:00');
    expect(ScholarshipPeriod::current()?->is($period))->toBeTrue()->and($period->isOpen())->toBeTrue();

    $this->travelTo('2027-03-31 17:59:59');
    expect(ScholarshipPeriod::current()?->is($period))->toBeTrue();

    $this->travelTo('2027-03-31 18:00:00');
    expect(ScholarshipPeriod::current())->toBeNull()->and($period->isOpen())->toBeFalse();
});

it('validates the form and rejects overlaps there too', function () {
    ScholarshipPeriod::factory()->create(['opens_at' => '2027-01-01 00:00:00', 'closes_at' => '2027-02-01 00:00:00']);

    Livewire::actingAs(periodAdmin())->test(CreateScholarshipPeriod::class)
        ->fillForm(['title' => null, 'opens_at' => null, 'closes_at' => null])
        ->call('create')
        ->assertHasFormErrors(['title' => 'required', 'opens_at' => 'required', 'closes_at' => 'required']);

    Livewire::test(CreateScholarshipPeriod::class)
        ->fillForm(['title' => 'Çakışan', 'opens_at' => '2027-01-15 00:00:00', 'closes_at' => '2027-02-15 00:00:00'])
        ->call('create')
        ->assertHasFormErrors(['closes_at']);

    Livewire::test(CreateScholarshipPeriod::class)
        ->fillForm(['title' => 'Ters', 'opens_at' => '2027-06-15 00:00:00', 'closes_at' => '2027-06-01 00:00:00'])
        ->call('create')
        ->assertHasFormErrors(['closes_at']);

    Livewire::test(CreateScholarshipPeriod::class)
        ->fillForm(['title' => '2027 Güz Bursu', 'opens_at' => '2027-06-01 00:00:00', 'closes_at' => '2027-06-30 00:00:00'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(ScholarshipPeriod::query()->where('title', '2027 Güz Bursu')->exists())->toBeTrue();
});

it('lets the committee manage periods and keeps the viewer and editor out', function () {
    $period = ScholarshipPeriod::factory()->create();

    $this->actingAs(userWithRole('burs_komisyonu', mfa: true))->get('/panel/scholarship-periods')->assertOk();
    $this->get('/panel/scholarship-periods/create')->assertOk();
    $this->get("/panel/scholarship-periods/{$period->id}/edit")->assertOk();

    foreach (['izleyici', 'editor', 'uyelik_sorumlusu'] as $role) {
        $this->actingAs(userWithRole($role, mfa: true))->get('/panel/scholarship-periods')->assertForbidden();
    }
});

it('shows the open badge and the application count', function () {
    $open = ScholarshipPeriod::factory()->current()->create(['title' => 'Açık dönem']);
    $closed = ScholarshipPeriod::factory()->closed()->create(['title' => 'Kapalı dönem']);
    ScholarshipApplication::factory()->count(2)->for($open, 'period')->create();

    $component = Livewire::actingAs(periodAdmin())->test(ListScholarshipPeriods::class)
        ->assertCanSeeTableRecords([$open, $closed])
        ->assertSee('Açık')
        ->assertSee('Kapalı');

    expect($component->instance()->getTable()->getRecords()->firstWhere('id', $open->id)->applications_count)->toBe(2);
});

it('does not delete a period that has applications', function () {
    $period = ScholarshipPeriod::factory()->closed()->create();
    ScholarshipApplication::factory()->for($period, 'period')->create();
    $empty = ScholarshipPeriod::factory()->closed()->create();

    Livewire::actingAs(periodAdmin())->test(ListScholarshipPeriods::class)
        ->callAction(TestAction::make('delete')->table($period))
        ->assertNotified();

    expect(ScholarshipPeriod::query()->whereKey($period->id)->exists())->toBeTrue()
        ->and(fn () => $period->delete())->toThrow(ValidationException::class);

    Livewire::test(ListScholarshipPeriods::class)
        ->callAction(TestAction::make('delete')->table($empty));

    expect(ScholarshipPeriod::query()->whereKey($empty->id)->exists())->toBeFalse();
});

it('edits a period without clashing with itself', function () {
    $period = ScholarshipPeriod::factory()->create();

    Livewire::actingAs(periodAdmin())->test(EditScholarshipPeriod::class, ['record' => $period->getKey()])
        ->fillForm(['title' => 'Güncel'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($period->fresh()->title)->toBe('Güncel');
});
