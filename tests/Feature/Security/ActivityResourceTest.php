<?php

use App\Filament\Resources\Activities\Pages\ListActivities;
use App\Filament\Resources\Activities\Pages\ViewActivity;
use App\Filament\Resources\Activities\Tables\ActivitiesTable;
use App\Filament\Widgets\LatestActivityWidget;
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

const EVENT_LABELS_TR = [
    'created' => 'Oluşturuldu',
    'updated' => 'Güncellendi',
    'deleted' => 'Silindi',
    'restored' => 'Geri alındı',
    'viewed' => 'Görüntülendi',
    'revealed' => 'Gizli alan gösterildi',
    'exported' => 'Dışa aktarıldı',
    'downloaded' => 'Dosya indirildi',
    'permissions_synced' => 'İzinler değiştirildi',
    'roles_synced' => 'Roller değiştirildi',
];

it('labels every logged event in Turkish in the list and in the dashboard widget', function (string $event, string $label) {
    $admin = userWithRole('super_admin', mfa: true);
    $this->actingAs($admin);
    Activity::query()->delete();
    activity()->causedBy($admin)->event($event)->log($event);

    Livewire::test(ListActivities::class)->assertSee($label);
    Livewire::test(LatestActivityWidget::class)->assertSee($label);
})->with(array_map(fn (string $event, string $label): array => [$event, $label], array_keys(EVENT_LABELS_TR), EVENT_LABELS_TR));

it('shows the field names and the row count of an activity in its detail view', function () {
    $admin = userWithRole('super_admin', mfa: true);
    $this->actingAs($admin);
    $revealed = activity()->causedBy($admin)->withProperties(['fields' => ['phone', 'national_id']])->event('revealed')->log('revealed');
    $exported = activity()->causedBy($admin)->withProperties(['resource' => 'form_submissions', 'rows' => 37])->event('exported')->log('exported');
    $synced = activity()->causedBy($admin)->withProperties(['added' => ['posts.view'], 'removed' => ['posts.update']])->event('permissions_synced')->log('permissions_synced');
    $roles = activity()->causedBy($admin)->withProperties(['old_roles' => ['editor'], 'new_roles' => ['izleyici']])->event('roles_synced')->log('roles_synced');

    Livewire::test(ViewActivity::class, ['record' => $revealed->getKey()])
        ->assertSee('Alanlar')->assertSee('phone')->assertSee('national_id');
    Livewire::test(ViewActivity::class, ['record' => $exported->getKey()])
        ->assertSee('Satır sayısı')->assertSee('37');
    Livewire::test(ViewActivity::class, ['record' => $synced->getKey()])
        ->assertSee('posts.view')->assertSee('posts.update');
    Livewire::test(ViewActivity::class, ['record' => $roles->getKey()])
        ->assertSee('editor')->assertSee('izleyici');
});

it('opens the detail view of an activity whose properties were cleared', function () {
    $admin = userWithRole('super_admin', mfa: true);
    $this->actingAs($admin);
    $activity = activity()->causedBy($admin)->event('deleted')->log('deleted');
    $activity->forceFill(['properties' => []])->save();

    Livewire::test(ViewActivity::class, ['record' => $activity->getKey()])->assertSuccessful();
});
