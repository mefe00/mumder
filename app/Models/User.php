<?php

namespace App\Models;

use App\Enums\RoleName;
use App\Models\Concerns\LogsChanges;
use App\Support\LastSuperAdminException;
use App\Support\Permissions;
use App\Support\SuperAdminGuard;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use SensitiveParameter;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property string|null $app_authentication_secret
 * @property array<int, string>|null $app_authentication_recovery_codes
 */
#[Fillable(['name', 'email', 'password', 'is_active'])]
#[Hidden(['password', 'remember_token', 'app_authentication_secret', 'app_authentication_recovery_codes'])]
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, LogsChanges, Notifiable;

    /**
     * Mirrors the column default so a freshly created model is active without a refresh.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['is_active' => true];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'app_authentication_secret' => 'encrypted',
            'app_authentication_recovery_codes' => 'encrypted:array',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * Backup defence for changes made outside the panel (tinker, commands, imports): the last
     * active super admin can neither be deactivated nor deleted. Removing the role goes through
     * the permission pivot and raises no model event, so the panel checks that on its own.
     *
     * The listeners are registered before the traits boot on purpose: HasRoles detaches the roles in
     * its own "deleting" listener, and the check must still see the super_admin role when it runs.
     */
    protected static function boot(): void
    {
        static::updating(function (User $user): void {
            if ($user->isDirty('is_active') && ! $user->is_active && SuperAdminGuard::isLastActiveSuperAdmin($user)) {
                throw new LastSuperAdminException(SuperAdminGuard::DEACTIVATE_MESSAGE);
            }
        });

        static::deleting(function (User $user): void {
            if (SuperAdminGuard::isLastActiveSuperAdmin($user)) {
                throw new LastSuperAdminException(SuperAdminGuard::DELETE_MESSAGE);
            }
        });

        parent::boot();
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'panel'
            && $this->is_active
            && $this->roles->isNotEmpty();
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(RoleName::SuperAdmin->value);
    }

    /**
     * The super admin and anyone who can list or open applicant data (through any role) must use two-step login.
     */
    public function requiresMultiFactor(): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->getAllPermissions()->pluck('name')->intersect(Permissions::applicantDataViewing())->isNotEmpty();
    }

    public function getAppAuthenticationSecret(): ?string
    {
        return $this->app_authentication_secret;
    }

    public function saveAppAuthenticationSecret(#[SensitiveParameter] ?string $secret): void
    {
        $this->app_authentication_secret = $secret;
        $this->save();
    }

    public function getAppAuthenticationHolderName(): string
    {
        return $this->email;
    }

    /**
     * @return array<int, string>|null
     */
    public function getAppAuthenticationRecoveryCodes(): ?array
    {
        return $this->app_authentication_recovery_codes;
    }

    /**
     * @param  array<int, string>|null  $codes
     */
    public function saveAppAuthenticationRecoveryCodes(#[SensitiveParameter] ?array $codes): void
    {
        $this->app_authentication_recovery_codes = $codes;
        $this->save();
    }
}
