<?php

use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\Fixtures\FixtureTables;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)
    ->in('Unit');

pest()->beforeEach(fn () => FixtureTables::ensure())
    ->in('Feature/Foundation');

// The preview pages ask Vite for their assets; CI has no build, so the tags are left out of the tests.
pest()->beforeEach(fn () => $this->withoutVite())
    ->in('Feature/Preview');

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/

/**
 * Create a user holding the given role. Seeds the roles first when they are missing,
 * so tests never depend on execution order. $mfa writes a fake app authentication secret.
 *
 * @param  array<string, mixed>  $attrs
 */
function userWithRole(string $role, array $attrs = [], bool $mfa = false): User
{
    if (! Role::query()->where('name', $role)->where('guard_name', 'web')->exists()) {
        app(RolesSeeder::class)->run();
    }

    $user = User::factory()->create($mfa ? ['app_authentication_secret' => 'JBSWY3DPEHPK3PXP', ...$attrs] : $attrs);
    $user->assignRole($role);

    return $user;
}
