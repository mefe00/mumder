<?php

namespace App\Filament\Resources\Roles;

use App\Support\Permissions;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

/**
 * Server-side guard for the roles screen: whatever the form posts, a role can only receive
 * permissions from Permissions::assignable(). The checkbox lists do not offer the rest, and
 * this rejects crafted payloads that try anyway (KVKK: permanent deletion stays with the super admin).
 */
class SyncRolePermissions
{
    /**
     * @param  array<int, string>  $names
     *
     * @throws ValidationException
     */
    public function handle(Role $role, array $names): void
    {
        $names = array_values(array_unique($names));
        $rejected = array_values(array_diff($names, Permissions::assignable()));

        if ($rejected !== []) {
            throw ValidationException::withMessages([
                'data.permissions' => 'Bu izinler bir role verilemez: '.implode(', ', $rejected),
            ]);
        }

        $role->syncPermissions($names);
    }
}
