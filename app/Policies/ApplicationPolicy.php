<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Applicant data with a public intake (membership and scholarship applications): nothing is created
 * from the panel, permanent deletion stays with the super admin whatever the permissions say, and
 * revealing masked fields needs the same permission as opening the record.
 */
abstract class ApplicationPolicy extends ResourcePolicy
{
    public function create(User $user): bool
    {
        return false;
    }

    public function reveal(User $user, Model $record): bool
    {
        return $user->can("{$this->resource}.view");
    }

    public function delete(User $user, Model $record): bool
    {
        return $user->isSuperAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function forceDelete(User $user, Model $record): bool
    {
        return $user->isSuperAdmin();
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }
}
