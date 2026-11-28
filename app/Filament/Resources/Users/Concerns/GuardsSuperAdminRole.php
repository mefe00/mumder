<?php

namespace App\Filament\Resources\Users\Concerns;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

/**
 * Only a super admin may hand out the super_admin role. The roles select hides it for everyone else,
 * and this re-checks the submitted state on the server so a crafted payload cannot add it.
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
}
