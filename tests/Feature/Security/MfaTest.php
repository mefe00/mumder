<?php

use App\Http\Middleware\EnsureMultiFactorIsSetUp;
use App\Models\User;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

const MFA_SETUP_URL = '/panel/multi-factor-authentication/set-up';

it('requires MFA for super admin and applicant-data roles only', function () {
    expect(userWithRole('super_admin')->requiresMultiFactor())->toBeTrue();
    expect(userWithRole('burs_komisyonu')->requiresMultiFactor())->toBeTrue();
    expect(userWithRole('uyelik_sorumlusu')->requiresMultiFactor())->toBeTrue();
    expect(userWithRole('editor')->requiresMultiFactor())->toBeFalse();
    expect(userWithRole('izleyici')->requiresMultiFactor())->toBeFalse();
});

it('pins the MFA setup URL', function () {
    expect(parse_url((string) Filament::getSetUpRequiredMultiFactorAuthenticationUrl(), PHP_URL_PATH))->toBe(MFA_SETUP_URL);
});

it('sends a super admin without MFA to the setup screen', function () {
    $this->actingAs(userWithRole('super_admin'))->get('/panel')->assertRedirect(url(MFA_SETUP_URL));
});

it('sends applicant-data roles without MFA to the setup screen', function (string $role) {
    $this->actingAs(userWithRole($role))->get('/panel')->assertRedirect(url(MFA_SETUP_URL));
})->with(['burs_komisyonu', 'uyelik_sorumlusu']);

it('shows the setup screen to a super admin without MFA', function () {
    $this->actingAs(userWithRole('super_admin'))->get(MFA_SETUP_URL)->assertOk();
});

it('lets an editor without MFA open the panel', function () {
    $this->actingAs(userWithRole('editor'))->get('/panel')->assertOk();
});

it('lets a super admin who has set up MFA open the panel', function () {
    $this->actingAs(userWithRole('super_admin', mfa: true))->get('/panel')->assertOk();
});

it('stores the secret and recovery codes encrypted and hidden', function () {
    $user = userWithRole('editor');
    $user->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    $user->saveAppAuthenticationRecoveryCodes(['hash-1', 'hash-2']);

    $raw = DB::table('users')->where('id', $user->id)->first();

    expect($raw->app_authentication_secret)->not->toContain('JBSWY3DPEHPK3PXP')
        ->and($raw->app_authentication_recovery_codes)->not->toContain('hash-1');

    $fresh = User::find($user->id);

    expect($fresh->getAppAuthenticationSecret())->toBe('JBSWY3DPEHPK3PXP')
        ->and($fresh->getAppAuthenticationRecoveryCodes())->toBe(['hash-1', 'hash-2'])
        ->and($fresh->toArray())->not->toHaveKeys(['app_authentication_secret', 'app_authentication_recovery_codes'])
        ->and(AppAuthentication::make()->isEnabled($fresh))->toBeTrue();
});

it('never writes MFA secrets or passwords to the activity log', function () {
    $user = userWithRole('editor');
    Activity::query()->delete();

    $user->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    $user->saveAppAuthenticationRecoveryCodes(['hash-1']);
    $user->update(['password' => 'yeni-parola-12345', 'name' => 'Yeni Ad']);

    $logged = Activity::query()->get()->map(fn (Activity $a): string => json_encode($a->properties))->implode('|');

    expect($logged)->not->toContain('JBSWY3DPEHPK3PXP')
        ->not->toContain('hash-1')
        ->not->toContain('yeni-parola')
        ->not->toContain('password')
        ->not->toContain('app_authentication');
});

it('requires MFA once a role can see applicant data', function () {
    $viewer = userWithRole('izleyici');
    expect($viewer->requiresMultiFactor())->toBeFalse();

    Role::findByName('izleyici')->givePermissionTo('form_submissions.view_any');

    $viewer = $viewer->fresh();
    expect($viewer->requiresMultiFactor())->toBeTrue();
    $this->actingAs($viewer)->get('/panel')->assertRedirect(url(MFA_SETUP_URL));

    $this->actingAs(userWithRole('editor'))->get('/panel')->assertOk();
});

it('requires MFA for a direct applicant-data permission too', function () {
    $user = userWithRole('izleyici');
    $user->givePermissionTo('scholarship_applications.view');

    expect($user->fresh()->requiresMultiFactor())->toBeTrue();
});

it('registers the MFA middleware as Livewire persistent middleware', function () {
    expect(Livewire\Livewire::getPersistentMiddleware())->toContain(EnsureMultiFactorIsSetUp::class);
});

/**
 * Posts the first Livewire snapshot found in the page to the Livewire update endpoint.
 */
function livewireUpdateFromPage(TestResponse $page): TestResponse
{
    preg_match_all('/wire:snapshot="([^"]*)"/', $page->getContent(), $matches);
    $snapshot = html_entity_decode($matches[1][0] ?? '', ENT_QUOTES);

    return test()->postJson(route('default-livewire.update'), [
        'components' => [['snapshot' => $snapshot, 'updates' => new stdClass, 'calls' => []]],
    ], ['X-Livewire' => 'true']);
}

it('lets Livewire updates through once MFA is set up', function () {
    $this->actingAs(userWithRole('super_admin', mfa: true));

    livewireUpdateFromPage($this->get('/panel/profile')->assertOk())->assertOk();
});

it('blocks Livewire updates of a panel page for a user who still has to set up MFA', function () {
    $admin = userWithRole('super_admin', mfa: true);
    $this->actingAs($admin);
    $page = $this->get('/panel/profile')->assertOk();

    // The authenticator is removed afterwards (e.g. reset): the same component can no longer update.
    $admin->forceFill(['app_authentication_secret' => null])->save();

    livewireUpdateFromPage($page)->assertRedirect(url(MFA_SETUP_URL));
});

it('lets the setup page itself keep working without MFA', function () {
    $this->actingAs(userWithRole('super_admin'));
    $page = $this->get(MFA_SETUP_URL)->assertOk();

    livewireUpdateFromPage($page)->assertOk();
});

it('does not query again for the MFA requirement on the same user instance', function () {
    $user = userWithRole('izleyici')->fresh();

    // Spatie keeps the loaded roles and permissions on the instance, so only the first call queries.
    $first = $user->requiresMultiFactor();

    DB::flushQueryLog();
    DB::enableQueryLog();

    expect($user->requiresMultiFactor())->toBe($first)
        ->and(DB::getQueryLog())->toBeEmpty();

    DB::disableQueryLog();
});
