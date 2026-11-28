<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Applicant data: viewing, updating and exporting follow the form_submissions.* permissions;
 * permanent deletion stays with the super admin whatever the permissions say.
 */
class FormSubmissionPolicy extends ResourcePolicy
{
    protected string $resource = 'form_submissions';

    public function create(User $user): bool
    {
        return false;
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
