<?php

use App\Models\User;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\MultiFactor\Pages\SetUpRequiredMultiFactorAuthentication;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PragmaRX\Google2FAQRCode\Google2FA;

/**
 * Opens the authenticator app setup modal on the "set up required" screen as the given user.
 */
function mountMfaSetUp(User $user): Testable
{
    return Livewire::actingAs($user)
        ->test(SetUpRequiredMultiFactorAuthentication::class)
        ->call('mountAction', 'setUpAppAuthentication', [], ['schemaComponent' => 'content.app']);
}

/**
 * Reads the secret and the plain recovery codes Filament keeps encrypted in the mounted action arguments.
 *
 * @return array{secret: string, recoveryCodes: array<int, string>}
 */
function mountedMfaSetUpData(Testable $component): array
{
    return decrypt($component->instance()->mountedActions[0]['arguments']['encrypted']);
}

/**
 * Fills the first step (valid one-time code and the current password) of the open setup modal.
 *
 * @param  array{secret: string, recoveryCodes: array<int, string>}  $data
 */
function fillMfaSetUpFirstStep(Testable $component, array $data): Testable
{
    return $component->fillForm([
        'code' => app(Google2FA::class)->getCurrentOtp($data['secret']),
        'password' => 'password',
    ], 'mountedActionSchema0');
}

it('generates recovery codes when the setup modal opens', function () {
    $component = mountMfaSetUp(userWithRole('super_admin'));

    expect(mountedMfaSetUpData($component)['recoveryCodes'])->toHaveCount(8)->each->toBeString()->not->toBeEmpty();
});

it('shows the recovery codes with copy and download links on the second step', function () {
    $component = mountMfaSetUp(userWithRole('super_admin'));
    $data = mountedMfaSetUpData($component);

    fillMfaSetUpFirstStep($component, $data)
        ->goToNextWizardStep()
        ->assertHasNoFormErrors([], 'mountedActionSchema0')
        ->assertWizardCurrentStep(2);

    // The modal lives in a Livewire partial that html() omits, so render the action schema itself.
    $html = $component->instance()->getSchema('mountedActionSchema0')->toHtml();

    expect($html)
        ->toContain('download="recovery-codes.txt"')
        ->toContain('href="data:application/octet-stream,')
        ->toContain('kopyalamak')
        ->toContain('indirmek')
        ->toContain('Tüm kodları')
        ->toContain(' ya da ')
        ->toContain('için tıklayın.')
        ->not->toContain(' or ');

    foreach ($data['recoveryCodes'] as $code) {
        expect($html)->toContain($code);
    }
});

it('does not move to the recovery codes step with a wrong one-time code', function () {
    $component = mountMfaSetUp(userWithRole('super_admin'));

    $component->fillForm(['code' => '000000', 'password' => 'password'], 'mountedActionSchema0')
        ->goToNextWizardStep()
        ->assertHasFormErrors(['code'], 'mountedActionSchema0')
        ->assertWizardCurrentStep(1);
});

it('stores hashed recovery codes encrypted once the setup is completed', function () {
    $user = userWithRole('super_admin');
    $component = mountMfaSetUp($user);
    $data = mountedMfaSetUpData($component);

    fillMfaSetUpFirstStep($component, $data)->callMountedAction();

    $fresh = $user->fresh();
    $raw = DB::table('users')->where('id', $user->id)->first();

    expect($fresh->getAppAuthenticationSecret())->toBe($data['secret'])
        ->and($fresh->getAppAuthenticationRecoveryCodes())->toHaveCount(8)
        ->and(AppAuthentication::make()->isEnabled($fresh))->toBeTrue()
        ->and($raw->app_authentication_secret)->not->toContain($data['secret'])
        ->and(Hash::check($data['recoveryCodes'][0], $fresh->getAppAuthenticationRecoveryCodes()[0]))->toBeTrue();

    foreach ($data['recoveryCodes'] as $code) {
        expect($raw->app_authentication_recovery_codes)->not->toContain($code);
    }

    // The column holds a ciphertext, not the JSON list of hashes.
    expect($raw->app_authentication_recovery_codes)->not->toContain('$2y$')
        ->and(json_decode((string) $raw->app_authentication_recovery_codes))->toBeNull();
});

it('accepts a recovery code only once', function () {
    $user = userWithRole('super_admin');
    $component = mountMfaSetUp($user);
    $data = mountedMfaSetUpData($component);

    fillMfaSetUpFirstStep($component, $data)->callMountedAction();

    $mfa = AppAuthentication::make()->recoverable();
    $user = $user->fresh();
    $code = $data['recoveryCodes'][0];

    expect($mfa->verifyRecoveryCode($code, $user))->toBeTrue()
        ->and($user->fresh()->getAppAuthenticationRecoveryCodes())->toHaveCount(7)
        ->and($mfa->verifyRecoveryCode($code, $user->fresh()))->toBeFalse()
        ->and($mfa->verifyRecoveryCode($data['recoveryCodes'][1], $user->fresh()))->toBeTrue();
});

it('offers regenerating the recovery codes once MFA is set up', function () {
    $this->actingAs(userWithRole('super_admin', mfa: true))
        ->get('/panel/profile')
        ->assertOk()
        ->assertSee('Kurtarma kodlarını yeniden oluştur');
});

it('translates the recovery code strings of the authenticator app into Turkish', function () {
    expect(__('filament-panels::auth/multi-factor/recovery-codes-modal-content.actions.0'))->toBe('Tüm kodları')
        ->and(__('filament-panels::auth/multi-factor/recovery-codes-modal-content.actions.1'))->toBe('ya da')
        ->and(__('filament-panels::auth/multi-factor/recovery-codes-modal-content.actions.2'))->toBe('için tıklayın.')
        ->and(__('filament-panels::auth/multi-factor/app/provider.login_form.label'))->toBe('Doğrulama uygulamanızdaki kodu kullanın');
});

it('leaves no untranslated English in the authenticator app strings', function () {
    $loader = app('translator')->getLoader();
    $identical = [];

    foreach (['recovery-codes-modal-content', 'app/provider', 'app/actions/set-up', 'app/actions/disable', 'app/actions/regenerate-recovery-codes', 'pages/set-up-required-multi-factor-authentication'] as $group) {
        $en = Arr::dot($loader->load('en', "auth/multi-factor/{$group}", 'filament-panels'));
        $tr = Arr::dot($loader->load('tr', "auth/multi-factor/{$group}", 'filament-panels'));

        foreach ($en as $key => $value) {
            if ($value === ($tr[$key] ?? null) && ! str_contains((string) $value, '<x-filament')) {
                $identical[] = "{$group}.{$key}";
            }
        }
    }

    expect($identical)->toBe([]);
});
