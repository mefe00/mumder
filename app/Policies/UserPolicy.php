<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class UserPolicy extends ResourcePolicy
{
    protected string $resource = 'users';

    /**
     * Only a super admin may change a super admin (password, roles, activation).
     */
    public function update(User $user, Model $record): bool
    {
        if ($record instanceof User && $record->isSuperAdmin() && ! $user->isSuperAdmin()) {
            return false;
        }

        return parent::update($user, $record);
    }

    public function delete(User $user, Model $record): bool
    {
        if ($record instanceof User && $record->isSuperAdmin() && ! $user->isSuperAdmin()) {
            return false;
        }

        return parent::delete($user, $record);
    }
}
