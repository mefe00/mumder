<?php

namespace App\Filament\Resources\Users\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * The role pivot raises no model event, so the roles form logs its own changes: the role names
 * before the save are remembered and compared with the names afterwards.
 */
trait LogsRoleChanges
{
    /** @var array<int, string> */
    protected array $rolesBeforeSave = [];

    protected function rememberRoles(): void
    {
        $record = $this->getRecord();

        $this->rolesBeforeSave = $record instanceof User ? $this->roleNames($record) : [];
    }

    protected function logRoleChanges(): void
    {
        $record = $this->getRecord();

        if (! $record instanceof User) {
            return;
        }

        $record->unsetRelation('roles');
        $after = $this->roleNames($record);

        if ($after === $this->rolesBeforeSave) {
            return;
        }

        $actor = Auth::user();

        activity()
            ->performedOn($record)
            ->causedBy($actor instanceof Model ? $actor : null)
            ->withProperties(['old_roles' => $this->rolesBeforeSave, 'new_roles' => $after])
            ->event('roles_synced')
            ->log('roles_synced');
    }

    /**
     * @return array<int, string>
     */
    private function roleNames(User $user): array
    {
        return $user->roles()->pluck('name')->sort()->values()->all();
    }
}
