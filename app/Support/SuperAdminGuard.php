<?php

namespace App\Support;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * The one rule behind "the last active super admin is protected": the system must always keep
 * at least one user who is active and holds the super_admin role. Panel screens, the user model
 * and the policy all ask this class, so they cannot drift apart.
 */
final class SuperAdminGuard
{
    public const DEACTIVATE_MESSAGE = 'Sistemdeki son aktif Süper Admin pasif yapılamaz.';

    public const REMOVE_ROLE_MESSAGE = 'Sistemdeki son aktif Süper Admin\'in Süper Admin rolü kaldırılamaz.';

    public const DELETE_MESSAGE = 'Sistemdeki son aktif Süper Admin silinemez.';

    /**
     * True when the stored user is the only active super admin. Reads the database (not cached
     * relations), so it also holds inside model events before the pending change is written.
     * An inactive super admin is not counted, and an unsaved user is never "the last". Roles are matched
     * by name through the relation, so a database without seeded roles simply has no super admins.
     */
    public static function isLastActiveSuperAdmin(User $user): bool
    {
        if (! $user->exists) {
            return false;
        }

        $activeSuperAdminIds = User::query()
            ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', RoleName::SuperAdmin->value))
            ->where('is_active', true)
            ->limit(2)
            ->pluck('id');

        return $activeSuperAdminIds->count() === 1 && $activeSuperAdminIds->first() === $user->getKey();
    }
}
