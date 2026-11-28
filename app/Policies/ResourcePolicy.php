<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Base policy: every ability maps to the "{resource}.{ability}" permission.
 *
 * Subclasses only set $resource. The super admin bypasses all of this via Gate::before.
 */
abstract class ResourcePolicy
{
    protected string $resource;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'view_any');
    }

    public function view(User $user, Model $record): bool
    {
        return $this->allows($user, 'view');
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'create');
    }

    public function update(User $user, Model $record): bool
    {
        return $this->allows($user, 'update');
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->allows($user, 'delete');
    }

    public function deleteAny(User $user): bool
    {
        return $this->allows($user, 'delete');
    }

    public function restore(User $user, Model $record): bool
    {
        return $this->allows($user, 'restore');
    }

    public function restoreAny(User $user): bool
    {
        return $this->allows($user, 'restore');
    }

    public function forceDelete(User $user, Model $record): bool
    {
        return $this->allows($user, 'force_delete');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $this->allows($user, 'force_delete');
    }

    public function publish(User $user, Model $record): bool
    {
        return $this->allows($user, 'publish');
    }

    public function export(User $user): bool
    {
        return $this->allows($user, 'export');
    }

    /**
     * Drag-and-drop ordering rewrites sort_order, so it needs the update permission.
     * Filament allows ordering when a policy has no "reorder" method, hence it is declared here.
     */
    public function reorder(User $user): bool
    {
        return $this->allows($user, 'update');
    }

    private function allows(User $user, string $ability): bool
    {
        return $user->can("{$this->resource}.{$ability}");
    }
}
