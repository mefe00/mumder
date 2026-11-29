<?php

namespace App\Filament\Resources\Roles;

use App\Support\Permissions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

/**
 * Server-side guard for the roles screen: whatever the form posts, a role can only receive
 * permissions from Permissions::assignable(). The checkbox lists do not offer the rest, and
 * this rejects crafted payloads that try anyway (KVKK: permanent deletion stays with the super admin).
 * Every real change is written to the activity log with the permission names gained and lost.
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

        $before = $role->permissions()->pluck('name')->all();

        $role->syncPermissions($names);

        $added = array_values(array_diff($names, $before));
        $removed = array_values(array_diff($before, $names));
        sort($added);
        sort($removed);

        // The permission pivot raises no model event, so the change is written to the audit trail here.
        if ($added !== [] || $removed !== []) {
            $actor = Auth::user();

            activity()
                ->performedOn($role)
                ->causedBy($actor instanceof Model ? $actor : null)
                ->withProperties(['added' => $added, 'removed' => $removed])
                ->event('permissions_synced')
                ->log('permissions_synced');
        }
    }
}
