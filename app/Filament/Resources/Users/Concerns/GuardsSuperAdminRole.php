<?php

namespace App\Filament\Resources\Users\Concerns;

use App\Enums\RoleName;
use App\Models\User;
use App\Support\SuperAdminGuard;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

/**
 * Only a super admin may hand out the super_admin role. The roles select hides it for everyone else,
 * and this re-checks the submitted state on the server so a crafted payload cannot add it.
 * The last active super admin can be neither deactivated nor demoted (see SuperAdminGuard).
 */
trait GuardsSuperAdminRole
{
    /**
     * @throws ValidationException
     */
    protected function assertCanAssignSelectedRoles(): void
    {
        $actor = auth()->user();

        if ($actor instanceof User && $actor->isSuperAdmin()) {
            return;
        }

        /** @var array<int, int|string> $selected */
        $selected = (array) ($this->form->getRawState()['roles'] ?? []);

        if ($selected !== [] && Role::query()->whereKey($selected)->where('name', RoleName::SuperAdmin->value)->exists()) {
            throw ValidationException::withMessages([
                'data.roles' => 'Süper Admin rolünü yalnızca bir Süper Admin verebilir.',
            ]);
        }
    }

    /**
     * Blocks a save that would leave the system without an active super admin, with an error on
     * the field that causes it. The role pivot raises no model event, so this is the role guard.
     *
     * @throws ValidationException
     */
    protected function assertKeepsLastSuperAdmin(Model $record): void
    {
        if (! $record instanceof User || ! SuperAdminGuard::isLastActiveSuperAdmin($record)) {
            return;
        }

        $state = $this->form->getRawState();
        $errors = [];

        if (array_key_exists('is_active', $state) && ! $state['is_active']) {
            $errors['data.is_active'] = SuperAdminGuard::DEACTIVATE_MESSAGE;
        }

        if (array_key_exists('roles', $state)) {
            $keepsRole = Role::query()
                ->whereKey((array) $state['roles'])
                ->where('name', RoleName::SuperAdmin->value)
                ->exists();

            if (! $keepsRole) {
                $errors['data.roles'] = SuperAdminGuard::REMOVE_ROLE_MESSAGE;
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
