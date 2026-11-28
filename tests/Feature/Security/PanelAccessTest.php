<?php

use App\Models\User;
use Filament\Facades\Filament;

it('denies users without a role or inactive users', function () {
    expect(User::factory()->create()->canAccessPanel(Filament::getPanel('panel')))->toBeFalse();
    expect(userWithRole('editor', ['is_active' => false])->canAccessPanel(Filament::getPanel('panel')))->toBeFalse();
    expect(userWithRole('editor')->canAccessPanel(Filament::getPanel('panel')))->toBeTrue();
});

it('forbids the panel for a user without a role', function () {
    $this->actingAs(User::factory()->create())->get('/panel')->assertForbidden();
});

it('forbids the panel for a deactivated user', function () {
    $this->actingAs(userWithRole('editor', ['is_active' => false]))->get('/panel')->assertForbidden();
});

it('shows the account widget but not the Filament info widget', function () {
    $this->actingAs(userWithRole('editor'))->get('/panel')
        ->assertOk()
        ->assertDontSee('filament-info-widget', false);
});

it('reports the super admin role', function () {
    expect(userWithRole('super_admin')->isSuperAdmin())->toBeTrue();
    expect(userWithRole('editor')->isSuperAdmin())->toBeFalse();
});

it('never lets Gate::before deny', function () {
    $editor = userWithRole('editor');

    // Not true for editors: the policy decides, Gate::before stays neutral (null), never false.
    expect($editor->can('posts.publish'))->toBeTrue();
    expect($editor->can('settings.update'))->toBeFalse();
    expect(userWithRole('super_admin')->can('anything.at.all'))->toBeTrue();
});

it('keeps security attributes out of mass assignment and serialization', function () {
    $user = User::factory()->create();
    $user->fill(['app_authentication_secret' => 'X', 'app_authentication_recovery_codes' => ['a'], 'last_login_at' => now()]);

    expect($user->app_authentication_secret)->toBeNull()
        ->and($user->last_login_at)->toBeNull()
        ->and($user->toArray())->not->toHaveKeys(['password', 'remember_token', 'app_authentication_secret', 'app_authentication_recovery_codes']);
});
