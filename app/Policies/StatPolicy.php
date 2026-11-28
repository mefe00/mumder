<?php

namespace App\Policies;

use App\Models\User;

class StatPolicy extends ResourcePolicy
{
    protected string $resource = 'stats';

    /**
     * Drag-and-drop ordering rewrites sort_order, so it needs the update permission.
     */
    public function reorder(User $user): bool
    {
        return $user->can('stats.update');
    }
}
