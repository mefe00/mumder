<?php

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

it('lets only super admin list users', function () {
    $this->actingAs(userWithRole('editor'))->get('/panel/users')->assertForbidden();
    $this->actingAs(userWithRole('super_admin', mfa: true))->get('/panel/users')->assertOk();
});

it('forbids the other roles', function (string $role) {
    $this->actingAs(userWithRole($role, mfa: true))->get('/panel/users')->assertForbidden();
    $this->get('/panel/roles')->assertForbidden();
    $this->get('/panel/activities')->assertForbidden();
})->with(['editor', 'burs_komisyonu', 'uyelik_sorumlusu', 'izleyici']);

it('lists users with their role labels', function () {
    $admin = userWithRole('super_admin', mfa: true);
    $editor = userWithRole('editor');

    Livewire::actingAs($admin)->test(ListUsers::class)
        ->assertCanSeeTableRecords([$admin, $editor])
        ->assertSee('Editör')
        ->assertSee('Süper Admin');
});

it('filters users by role and active state', function () {
    $admin = userWithRole('super_admin', mfa: true);
    $editor = userWithRole('editor');
    $inactive = userWithRole('izleyici', ['is_active' => false]);

    $roleId = Role::findByName('editor')->id;

    Livewire::actingAs($admin)->test(ListUsers::class)
        ->filterTable('roles', $roleId)
        ->assertCanSeeTableRecords([$editor])
        ->assertCanNotSeeTableRecords([$admin, $inactive]);

    Livewire::actingAs($admin)->test(ListUsers::class)
        ->filterTable('is_active', false)
        ->assertCanSeeTableRecords([$inactive])
        ->assertCanNotSeeTableRecords([$admin, $editor]);
});

it('creates a user with roles and a hashed password', function () {
    $admin = userWithRole('super_admin', mfa: true);
    $roleId = Role::findByName('editor')->id;

    Livewire::actingAs($admin)->test(CreateUser::class)
        ->fillForm([
            'name' => 'Yeni Kullanıcı',
            'email' => 'yeni@example.com',
            'roles' => [$roleId],
            'is_active' => true,
            'password' => 'cok-guvenli-parola-1',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $user = User::where('email', 'yeni@example.com')->firstOrFail();

    expect($user->hasRole('editor'))->toBeTrue()
        ->and(Hash::check('cok-guvenli-parola-1', $user->password))->toBeTrue()
        ->and($user->password)->not->toBe('cok-guvenli-parola-1');
});

it('validates the create form', function () {
    $admin = userWithRole('super_admin', mfa: true);
    $existing = userWithRole('editor');

    Livewire::actingAs($admin)->test(CreateUser::class)
        ->fillForm(['name' => '', 'email' => 'not-an-email', 'password' => ''])
        ->call('create')
        ->assertHasFormErrors(['name' => 'required', 'email' => 'email', 'password' => 'required']);

    Livewire::actingAs($admin)->test(CreateUser::class)
        ->fillForm(['name' => 'X', 'email' => $existing->email, 'password' => 'kisa-parola'])
        ->call('create')
        ->assertHasFormErrors(['email' => 'unique', 'password' => 'min']);
});

it('keeps the password when it is left empty on edit and changes it when provided', function () {
    $admin = userWithRole('super_admin', mfa: true);
    $target = userWithRole('editor');
    $hash = $target->password;

    Livewire::actingAs($admin)->test(EditUser::class, ['record' => $target->getKey()])
        ->fillForm(['name' => 'Degisti', 'password' => ''])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($target->fresh()->password)->toBe($hash)->and($target->fresh()->name)->toBe('Degisti');

    Livewire::actingAs($admin)->test(EditUser::class, ['record' => $target->getKey()])
        ->fillForm(['password' => 'yepyeni-parola-123'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Hash::check('yepyeni-parola-123', $target->fresh()->password))->toBeTrue();
});

it('can deactivate a user', function () {
    $admin = userWithRole('super_admin', mfa: true);
    $target = userWithRole('editor');

    Livewire::actingAs($admin)->test(EditUser::class, ['record' => $target->getKey()])
        ->fillForm(['is_active' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($target->fresh()->is_active)->toBeFalse()
        ->and($target->fresh()->canAccessPanel(Filament\Facades\Filament::getPanel('panel')))->toBeFalse();
});

function userManager(): User
{
    $manager = userWithRole('editor');
    $manager->givePermissionTo(['users.view_any', 'users.view', 'users.create', 'users.update']);

    return $manager;
}

it('does not offer the super admin role to a non super admin', function () {
    $superAdminId = Role::findByName('super_admin')->id;
    $editorId = Role::findByName('editor')->id;
    $manager = userManager();

    Livewire::actingAs($manager)->test(CreateUser::class)
        ->assertFormFieldExists('roles', fn (Select $field): bool => ! array_key_exists($superAdminId, $field->getOptions())
            && array_key_exists($editorId, $field->getOptions()));

    $admin = userWithRole('super_admin', mfa: true);

    Livewire::actingAs($admin)->test(CreateUser::class)
        ->assertFormFieldExists('roles', fn (Select $field): bool => array_key_exists($superAdminId, $field->getOptions()));
});

it('rejects a crafted super admin role assignment on create', function () {
    $superAdminId = Role::findByName('super_admin')->id;

    Livewire::actingAs(userManager())->test(CreateUser::class)
        ->fillForm(['name' => 'Sızma', 'email' => 'sizma@example.com', 'password' => 'cok-guvenli-parola-1', 'is_active' => true])
        ->set('data.roles', [$superAdminId])
        ->call('create')
        ->assertHasErrors();

    expect(User::where('email', 'sizma@example.com')->exists())->toBeFalse();
});

it('rejects a crafted super admin role assignment on edit', function () {
    $superAdminId = Role::findByName('super_admin')->id;
    $target = userWithRole('editor');

    Livewire::actingAs(userManager())->test(EditUser::class, ['record' => $target->getKey()])
        ->set('data.roles', [$superAdminId])
        ->call('save')
        ->assertHasErrors();

    expect($target->fresh()->isSuperAdmin())->toBeFalse();
});

it('does not let a non super admin edit a super admin', function () {
    $victim = userWithRole('super_admin', mfa: true);

    expect(userManager()->can('update', $victim))->toBeFalse();
    expect(userManager()->can('update', userWithRole('editor')))->toBeTrue();
});

it('lets a super admin grant the super admin role', function () {
    $admin = userWithRole('super_admin', mfa: true);
    $target = userWithRole('editor');

    Livewire::actingAs($admin)->test(EditUser::class, ['record' => $target->getKey()])
        ->set('data.roles', [Role::findByName('super_admin')->id])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($target->fresh()->isSuperAdmin())->toBeTrue();
});

beforeEach(fn () => $this->seed(RolesSeeder::class));

it('logs a role change of a user with the old and new role names', function () {
    $admin = userWithRole('super_admin', mfa: true);
    $target = userWithRole('editor');
    Activity::query()->delete();

    Livewire::actingAs($admin)->test(EditUser::class, ['record' => $target->getKey()])
        ->fillForm(['roles' => [Role::findByName('izleyici')->id]])
        ->call('save')
        ->assertHasNoFormErrors();

    $log = Activity::query()->where('event', 'roles_synced')->sole();

    expect($log->description)->toBe('roles_synced')
        ->and($log->subject?->is($target))->toBeTrue()
        ->and($log->causer?->is($admin))->toBeTrue()
        ->and($log->properties['old_roles'])->toBe(['editor'])
        ->and($log->properties['new_roles'])->toBe(['izleyici']);
});

it('writes no roles log entry when a user is saved without a role change', function () {
    $admin = userWithRole('super_admin', mfa: true);
    $target = userWithRole('editor');
    Activity::query()->delete();

    Livewire::actingAs($admin)->test(EditUser::class, ['record' => $target->getKey()])
        ->fillForm(['name' => 'Sadece Ad'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Activity::query()->where('event', 'roles_synced')->exists())->toBeFalse();
});

it('logs the roles given to a new user', function () {
    $admin = userWithRole('super_admin', mfa: true);

    Livewire::actingAs($admin)->test(CreateUser::class)
        ->fillForm([
            'name' => 'Yeni Kisi', 'email' => 'yeni-kisi@example.com',
            'roles' => [Role::findByName('editor')->id], 'is_active' => true, 'password' => 'cok-guvenli-parola-1',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $log = Activity::query()->where('event', 'roles_synced')->sole();

    expect($log->subject?->is(User::where('email', 'yeni-kisi@example.com')->firstOrFail()))->toBeTrue()
        ->and($log->properties['old_roles'])->toBe([])
        ->and($log->properties['new_roles'])->toBe(['editor']);
});
