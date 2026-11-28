<?php

use App\Support\Permissions;
use Database\Seeders\RolesSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

it('grants the matrix', function (string $role, string $perm, bool $expected) {
    expect(userWithRole($role)->can($perm))->toBe($expected);
})->with([
    ['editor', 'posts.publish', true], ['editor', 'settings.update', false], ['editor', 'scholarship_applications.view_any', false],
    ['burs_komisyonu', 'scholarship_applications.export', true], ['burs_komisyonu', 'membership_applications.view_any', false],
    ['uyelik_sorumlusu', 'membership_applications.view', true], ['uyelik_sorumlusu', 'posts.update', false],
    ['izleyici', 'posts.view', true], ['izleyici', 'posts.update', false], ['izleyici', 'form_submissions.view_any', false],
    ['super_admin', 'users.delete', true], ['editor', 'scholarship_applications.delete', false],
    ['burs_komisyonu', 'scholarship_periods.delete', true], ['burs_komisyonu', 'pages.update_scholarship', true],
    ['burs_komisyonu', 'pages.update', false], ['burs_komisyonu', 'faqs.manage_scholarship', true],
    ['burs_komisyonu', 'scholarship_applications.delete', false], ['uyelik_sorumlusu', 'membership_applications.delete', false],
    ['editor', 'form_submissions.view_any', false], ['editor', 'users.view_any', false], ['editor', 'activity_log.view_any', false],
    ['izleyici', 'users.view_any', false], ['izleyici', 'scholarship_applications.view_any', false],
]);

it('creates every permission with the web guard', function () {
    app(RolesSeeder::class)->run();

    $names = Permission::query()->where('guard_name', 'web')->pluck('name')->all();

    expect($names)->toHaveCount(count(Permissions::all()))
        ->and(array_diff(Permissions::all(), $names))->toBe([]);
});

it('is idempotent', function () {
    app(RolesSeeder::class)->run();
    $permissions = Permission::count();
    $roles = Role::count();
    $editorPermissions = Role::findByName('editor')->permissions()->count();

    app(RolesSeeder::class)->run();

    expect(Permission::count())->toBe($permissions)
        ->and(Role::count())->toBe($roles)->toBe(5)
        ->and(Role::findByName('editor')->permissions()->count())->toBe($editorPermissions);
});

it('never seeds super admin only permissions or form submissions onto a role', function () {
    app(RolesSeeder::class)->run();

    foreach (Role::with('permissions')->get() as $role) {
        $given = $role->permissions->pluck('name')->all();

        expect(array_intersect($given, Permissions::superAdminOnly()))->toBe([]);
        expect(array_filter($given, fn (string $name): bool => str_starts_with($name, 'form_submissions.')))->toBe([]);
    }
});

it('removes stale permissions from a role when the matrix is re-seeded', function () {
    app(RolesSeeder::class)->run();
    Role::findByName('izleyici')->givePermissionTo('posts.update');

    app(RolesSeeder::class)->run();

    expect(Role::findByName('izleyici')->hasPermissionTo('posts.update'))->toBeFalse();
});
