<?php

use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\User;
use App\Policies\UserPolicy;
use App\Support\LastSuperAdminException;
use App\Support\SuperAdminGuard;
use Database\Seeders\RolesSeeder;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(fn () => $this->seed(RolesSeeder::class));

const LAST_ADMIN_DEACTIVATE_MESSAGE = 'Sistemdeki son aktif Süper Admin pasif yapılamaz.';
const LAST_ADMIN_ROLE_MESSAGE = 'Sistemdeki son aktif Süper Admin\'in Süper Admin rolü kaldırılamaz.';
const LAST_ADMIN_DELETE_MESSAGE = 'Sistemdeki son aktif Süper Admin silinemez.';

it('refuses to deactivate the last active super admin on the edit screen', function () {
    $admin = userWithRole('super_admin', mfa: true);

    $originalName = $admin->name;

    $component = Livewire::actingAs($admin)->test(EditUser::class, ['record' => $admin->getKey()])
        ->fillForm(['is_active' => false, 'name' => 'Değişmemeli'])
        ->call('save')
        ->assertHasFormErrors(['is_active']);

    expect($component->errors()->get('data.is_active'))->toBe([LAST_ADMIN_DEACTIVATE_MESSAGE])
        ->and($admin->fresh()->is_active)->toBeTrue()
        ->and($admin->fresh()->name)->toBe($originalName);
});

it('reports both errors when one submit deactivates and demotes the last active super admin', function () {
    $admin = userWithRole('super_admin', mfa: true);
    $originalName = $admin->name;

    $component = Livewire::actingAs($admin)->test(EditUser::class, ['record' => $admin->getKey()])
        ->fillForm(['is_active' => false, 'roles' => [Role::findByName('editor')->id], 'name' => 'Değişmemeli'])
        ->call('save')
        ->assertHasFormErrors(['is_active', 'roles']);

    expect($component->errors()->get('data.is_active'))->toBe([LAST_ADMIN_DEACTIVATE_MESSAGE])
        ->and($component->errors()->get('data.roles'))->toBe([LAST_ADMIN_ROLE_MESSAGE]);

    $fresh = $admin->fresh();

    expect($fresh->is_active)->toBeTrue()
        ->and($fresh->isSuperAdmin())->toBeTrue()
        ->and($fresh->name)->toBe($originalName);
});

it('deletes users in a database without seeded roles', function () {
    Role::query()->delete();
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $user = User::factory()->create();

    expect(SuperAdminGuard::isLastActiveSuperAdmin($user))->toBeFalse()
        ->and($user->delete())->toBeTrue()
        ->and(User::query()->whereKey($user->getKey())->exists())->toBeFalse();
});

it('refuses to remove the super admin role of the last active super admin on the edit screen', function (array $roles) {
    $admin = userWithRole('super_admin', mfa: true);

    $component = Livewire::actingAs($admin)->test(EditUser::class, ['record' => $admin->getKey()])
        ->fillForm(['roles' => array_map(fn (string $name): int => Role::findByName($name)->id, $roles)])
        ->call('save')
        ->assertHasFormErrors(['roles']);

    expect($component->errors()->get('data.roles'))->toBe([LAST_ADMIN_ROLE_MESSAGE])
        ->and($admin->fresh()->isSuperAdmin())->toBeTrue();
})->with([
    'swapped for another role' => [['editor']],
    'all roles emptied' => [[]],
]);

it('lets the last active super admin save other changes', function () {
    $admin = userWithRole('super_admin', mfa: true);

    Livewire::actingAs($admin)->test(EditUser::class, ['record' => $admin->getKey()])
        ->fillForm(['name' => 'Yeni Ad'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($admin->fresh()->name)->toBe('Yeni Ad');
});

it('rejects deactivating the last active super admin outside the panel', function () {
    $admin = userWithRole('super_admin');

    expect(fn () => $admin->update(['is_active' => false]))
        ->toThrow(LastSuperAdminException::class, LAST_ADMIN_DEACTIVATE_MESSAGE);

    expect($admin->fresh()->is_active)->toBeTrue();
});

it('rejects deleting the last active super admin outside the panel', function () {
    $admin = userWithRole('super_admin');

    expect(fn () => $admin->delete())->toThrow(LastSuperAdminException::class, LAST_ADMIN_DELETE_MESSAGE);
    expect(fn () => $admin->forceDelete())->toThrow(LastSuperAdminException::class, LAST_ADMIN_DELETE_MESSAGE);

    // The refusal must come before spatie detaches the roles in its own deleting listener.
    expect(User::query()->whereKey($admin->getKey())->exists())->toBeTrue()
        ->and($admin->fresh()->isSuperAdmin())->toBeTrue();
});

it('lets the policy refuse deleting the last active super admin', function () {
    $admin = userWithRole('super_admin');
    $policy = new UserPolicy;

    expect($policy->delete($admin, $admin))->toBeFalse()
        ->and($policy->forceDelete($admin, $admin))->toBeFalse();

    $second = userWithRole('super_admin');

    expect($policy->delete($admin, $second))->toBeTrue();
});

it('leaves two active super admins free to be deactivated and demoted, then protects the remaining one', function () {
    $first = userWithRole('super_admin', mfa: true);
    $second = userWithRole('super_admin', mfa: true);

    expect(SuperAdminGuard::isLastActiveSuperAdmin($first))->toBeFalse()
        ->and(SuperAdminGuard::isLastActiveSuperAdmin($second))->toBeFalse();

    // The second one deactivates itself.
    Livewire::actingAs($second)->test(EditUser::class, ['record' => $second->getKey()])
        ->fillForm(['is_active' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($second->fresh()->is_active)->toBeFalse()
        ->and(SuperAdminGuard::isLastActiveSuperAdmin($first->fresh()))->toBeTrue();

    // Now the first one is the last: neither deactivation nor demotion is allowed.
    Livewire::actingAs($first)->test(EditUser::class, ['record' => $first->getKey()])
        ->fillForm(['is_active' => false])
        ->call('save')
        ->assertHasFormErrors(['is_active']);

    Livewire::actingAs($first)->test(EditUser::class, ['record' => $first->getKey()])
        ->fillForm(['roles' => [Role::findByName('editor')->id]])
        ->call('save')
        ->assertHasFormErrors(['roles']);

    expect($first->fresh()->is_active)->toBeTrue()
        ->and($first->fresh()->isSuperAdmin())->toBeTrue();
});

it('lets one of two active super admins lose the role', function () {
    $first = userWithRole('super_admin', mfa: true);
    $second = userWithRole('super_admin', mfa: true);

    Livewire::actingAs($first)->test(EditUser::class, ['record' => $second->getKey()])
        ->fillForm(['roles' => [Role::findByName('editor')->id]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($second->fresh()->isSuperAdmin())->toBeFalse()
        ->and(SuperAdminGuard::isLastActiveSuperAdmin($first->fresh()))->toBeTrue();
});

it('does not count an inactive super admin', function () {
    $active = userWithRole('super_admin');
    $inactive = userWithRole('super_admin', ['is_active' => false]);

    expect(SuperAdminGuard::isLastActiveSuperAdmin($active))->toBeTrue()
        ->and(SuperAdminGuard::isLastActiveSuperAdmin($inactive))->toBeFalse();

    // The inactive one is not protected and can be removed; the active one stays the last.
    $inactive->delete();

    expect(User::query()->whereKey($inactive->getKey())->exists())->toBeFalse()
        ->and(SuperAdminGuard::isLastActiveSuperAdmin($active))->toBeTrue();
});

it('does not protect users who are not super admins', function () {
    userWithRole('super_admin');
    $editor = userWithRole('editor');

    expect(SuperAdminGuard::isLastActiveSuperAdmin($editor))->toBeFalse();

    $editor->update(['is_active' => false]);
    $editor->delete();

    expect(User::query()->whereKey($editor->getKey())->exists())->toBeFalse();
});

it('lets a new super admin be reactivated and an unsaved model pass', function () {
    $inactive = userWithRole('super_admin', ['is_active' => false]);

    $inactive->update(['is_active' => true]);

    expect($inactive->fresh()->is_active)->toBeTrue()
        ->and(SuperAdminGuard::isLastActiveSuperAdmin(new User))->toBeFalse();
});
