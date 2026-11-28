<?php

use App\Filament\Resources\Activities\Pages\ListActivities;
use App\Filament\Resources\Activities\Pages\ViewActivity;
use App\Filament\Resources\Activities\Tables\ActivitiesTable;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

it('records who changed a user', function () {
    $admin = userWithRole('super_admin', mfa: true);
    $this->actingAs($admin);
    $u = userWithRole('editor');
    $u->update(['name' => 'Yeni Ad']);
    expect(Activity::latest('id')->first()->causer_id)->toBe($admin->id);
});

it('lets only super admin open the activity log', function () {
    $this->actingAs(userWithRole('editor'))->get('/panel/activities')->assertForbidden();
    $this->actingAs(userWithRole('super_admin', mfa: true))->get('/panel/activities')->assertOk();
});

it('lists activities and filters them by causer and subject type', function () {
    $admin = userWithRole('super_admin', mfa: true);
    $this->actingAs($admin);
    $u = userWithRole('editor');
    $u->update(['name' => 'Yeni Ad']);
    $mine = Activity::query()->where('causer_id', $admin->id)->latest('id')->firstOrFail();
    $other = Activity::forceCreate(['log_name' => 'default', 'description' => 'x', 'event' => 'created', 'subject_type' => 'App\\Models\\Post', 'subject_id' => 1]);

    Livewire::test(ListActivities::class)
        ->assertCanSeeTableRecords([$mine, $other])
        ->filterTable('causer_id', $admin->id)
        ->assertCanSeeTableRecords([$mine])
        ->assertCanNotSeeTableRecords([$other]);

    Livewire::test(ListActivities::class)
        ->filterTable('subject_type', 'App\\Models\\Post')
        ->assertCanSeeTableRecords([$other])
        ->assertCanNotSeeTableRecords([$mine]);
});

it('shows before and after values of the changed fields', function () {
    $admin = userWithRole('super_admin', mfa: true);
    $this->actingAs($admin);
    $u = userWithRole('editor', ['name' => 'Eski Ad']);
    $u->update(['name' => 'Yeni Ad']);
    $activity = Activity::query()->where('event', 'updated')->latest('id')->firstOrFail();

    Livewire::test(ViewActivity::class, ['record' => $activity->getKey()])
        ->assertSee('Eski Ad')
        ->assertSee('Yeni Ad');
});

it('is read only even for the super admin', function () {
    $admin = userWithRole('super_admin', mfa: true);
    $this->actingAs($admin);
    $activity = Activity::query()->latest('id')->firstOrFail();

    $this->get('/panel/activities/create')->assertNotFound();
    $this->get("/panel/activities/{$activity->id}/edit")->assertNotFound();
});

it('shows Turkish names for logged model types', function () {
    expect(ActivitiesTable::subjectTypeLabel(User::class))->toBe('Kullanıcı')
        ->and(ActivitiesTable::subjectTypeLabel('App\\Models\\Unknown'))->toBe('Unknown');

    $admin = userWithRole('super_admin', mfa: true);
    $this->actingAs($admin);
    userWithRole('editor')->update(['name' => 'Yeni Ad']);
    $activity = Activity::query()->latest('id')->firstOrFail();

    expect(ActivitiesTable::subjectLabel($activity))->toBe("Kullanıcı #{$activity->subject_id}");
    Livewire::test(ListActivities::class)->assertSee('Kullanıcı');
});
