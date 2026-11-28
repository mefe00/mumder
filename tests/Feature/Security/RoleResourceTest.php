<?php

use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Filament\Resources\Roles\SyncRolePermissions;
use App\Support\Permissions;
use Database\Seeders\RolesSeeder;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

it('lets only super admin open the roles screen', function () {
    $this->actingAs(userWithRole('editor'))->get('/panel/roles')->assertForbidden();
    $this->actingAs(userWithRole('super_admin', mfa: true))->get('/panel/roles')->assertOk();
});

it('lists the roles with Turkish names and counts', function () {
    $admin = userWithRole('super_admin', mfa: true);

    Livewire::actingAs($admin)->test(ListRoles::class)
        ->assertCanSeeTableRecords(Role::all())
        ->assertSee('Burs Komisyonu')
        ->assertSee('Üyelik Sorumlusu')
        ->assertSee('İzleyici');
});

it('does not offer super admin only permissions on the roles screen', function () {
    $admin = userWithRole('super_admin', mfa: true);
    $role = Role::findByName('izleyici');

    Livewire::actingAs($admin)->test(EditRole::class, ['record' => $role->getKey()])
        ->assertDontSee('form_submissions.delete')
        ->assertDontSee('scholarship_applications.force_delete');
});

it('lets super admin grant form submissions view to a role but not delete', function () {
    $admin = userWithRole('super_admin', mfa: true);
    $viewer = userWithRole('izleyici');
    $role = Role::findByName('izleyici');

    expect($viewer->can('form_submissions.view_any'))->toBeFalse();

    Livewire::actingAs($admin)->test(EditRole::class, ['record' => $role->getKey()])
        ->fillForm(['permissions' => ['form_submissions' => ['form_submissions.view_any']]])
        ->call('save')
        ->assertHasNoFormErrors();

    $viewer = $viewer->fresh();
    expect($viewer->can('form_submissions.view_any'))->toBeTrue();

    Livewire::actingAs($admin)->test(EditRole::class, ['record' => $role->getKey()])
        ->set('data.permissions.form_submissions', ['form_submissions.view_any', 'form_submissions.delete'])
        ->call('save')
        ->assertHasErrors();

    $viewer = $viewer->fresh();
    expect($role->fresh()->hasPermissionTo('form_submissions.delete'))->toBeFalse()
        ->and($viewer->can('form_submissions.delete'))->toBeFalse();
});

it('rejects every super admin only permission even if the payload is crafted', function (string $permission) {
    $admin = userWithRole('super_admin', mfa: true);
    $role = Role::findByName('editor');
    [$resource] = explode('.', $permission);

    Livewire::actingAs($admin)->test(EditRole::class, ['record' => $role->getKey()])
        ->set("data.permissions.{$resource}", [$permission])
        ->call('save')
        ->assertHasErrors();

    expect($role->fresh()->hasPermissionTo($permission))->toBeFalse();
})->with(Permissions::superAdminOnly());

it('keeps the role name read only', function () {
    $admin = userWithRole('super_admin', mfa: true);
    $role = Role::findByName('editor');

    Livewire::actingAs($admin)->test(EditRole::class, ['record' => $role->getKey()])
        ->set('data.name', 'hacked')
        ->call('save');

    expect($role->fresh()->name)->toBe('editor');
});

it('has no create page and cannot delete roles', function () {
    $admin = userWithRole('super_admin', mfa: true);
    $this->actingAs($admin)->get('/panel/roles/create')->assertNotFound();
});

it('rejects non-assignable permissions in the server-side sync, independent of the form', function (string $permission) {
    $role = Role::findByName('izleyici');
    $before = $role->permissions->pluck('name')->sort()->values()->all();

    expect(fn () => app(SyncRolePermissions::class)->handle($role, ['posts.view', $permission]))
        ->toThrow(ValidationException::class);

    expect($role->fresh()->permissions->pluck('name')->sort()->values()->all())->toBe($before);
})->with(['users.update', 'roles.update', 'users.view_any', 'settings.update', 'consent_texts.update', 'activity_log.view_any', 'form_submissions.delete']);

it('syncs assignable permissions server-side', function () {
    $role = Role::findByName('izleyici');

    app(SyncRolePermissions::class)->handle($role, ['posts.view', 'form_submissions.view_any']);

    expect($role->fresh()->permissions->pluck('name')->sort()->values()->all())->toBe(['form_submissions.view_any', 'posts.view']);
});

it('does not offer users, roles or settings permissions on the roles screen', function () {
    $admin = userWithRole('super_admin', mfa: true);
    $role = Role::findByName('izleyici');

    Livewire::actingAs($admin)->test(EditRole::class, ['record' => $role->getKey()])
        ->assertDontSee('Kullanıcılar')
        ->assertDontSee('Site ayarları')
        ->assertDontSee('İşlem kaydı');
});

beforeEach(fn () => $this->seed(RolesSeeder::class));
