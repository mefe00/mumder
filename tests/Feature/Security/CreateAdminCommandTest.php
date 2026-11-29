<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('creates a super admin with a secret password prompt', function () {
    $this->artisan('mumder:create-admin', ['email' => 'admin@example.com', '--name' => 'Yönetici'])
        ->expectsQuestion('Parola', 'cok-guvenli-parola-1')
        ->expectsQuestion('Parolayı doğrulayın', 'cok-guvenli-parola-1')
        ->assertSuccessful();

    $user = User::where('email', 'admin@example.com')->firstOrFail();

    expect($user->isSuperAdmin())->toBeTrue()
        ->and($user->name)->toBe('Yönetici')
        ->and($user->is_active)->toBeTrue()
        ->and(Hash::check('cok-guvenli-parola-1', $user->password))->toBeTrue();
});

it('rejects short passwords, mismatches and duplicate emails', function () {
    $this->artisan('mumder:create-admin', ['email' => 'a@example.com', '--name' => 'A'])
        ->expectsQuestion('Parola', 'kisa')
        ->expectsQuestion('Parolayı doğrulayın', 'kisa')
        ->assertFailed();

    $this->artisan('mumder:create-admin', ['email' => 'a@example.com', '--name' => 'A'])
        ->expectsQuestion('Parola', 'cok-guvenli-parola-1')
        ->expectsQuestion('Parolayı doğrulayın', 'baska-bir-parola-12')
        ->assertFailed();

    User::factory()->create(['email' => 'dup@example.com']);
    $this->artisan('mumder:create-admin', ['email' => 'dup@example.com', '--name' => 'A'])->assertFailed();

    expect(User::where('email', 'a@example.com')->exists())->toBeFalse();
});

it('reports a password mismatch with the Turkish attribute name', function () {
    $this->artisan('mumder:create-admin', ['email' => 'tr@example.com', '--name' => 'A'])
        ->expectsQuestion('Parola', 'cok-guvenli-parola-1')
        ->expectsQuestion('Parolayı doğrulayın', 'baska-bir-parola-12')
        ->expectsOutputToContain('Parola tekrarı eşleşmiyor.')
        ->assertFailed();

    expect(User::where('email', 'tr@example.com')->exists())->toBeFalse();
});
