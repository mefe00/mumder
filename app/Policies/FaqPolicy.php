<?php

namespace App\Policies;

use App\Enums\FaqCategory;
use App\Models\Faq;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * "faqs.{ability}" covers every category. Without it, "faqs.manage_scholarship" grants the same
 * abilities on the scholarship ("burs") category only (Burs Komisyonu).
 */
class FaqPolicy extends ResourcePolicy
{
    protected string $resource = 'faqs';

    public function viewAny(User $user): bool
    {
        return $user->can('faqs.view_any');
    }

    public function view(User $user, Model $record): bool
    {
        return $this->allowsRecord($user, 'view', $record);
    }

    /**
     * The category of a new record is not known here; it is enforced where the record is built.
     */
    public function create(User $user): bool
    {
        return $user->can('faqs.create') || $user->can('faqs.manage_scholarship');
    }

    public function update(User $user, Model $record): bool
    {
        return $this->allowsRecord($user, 'update', $record);
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->allowsRecord($user, 'delete', $record);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('faqs.delete') || $user->can('faqs.manage_scholarship');
    }

    public function restore(User $user, Model $record): bool
    {
        return $this->allowsRecord($user, 'restore', $record);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('faqs.restore') || $user->can('faqs.manage_scholarship');
    }

    public function reorder(User $user): bool
    {
        return $user->can('faqs.update') || $user->can('faqs.manage_scholarship');
    }

    /**
     * Users limited to the scholarship category: they hold manage_scholarship but not faqs.update.
     * The resource scopes its query and locks the category field for them.
     */
    public static function isScholarshipOnly(User $user): bool
    {
        return ! $user->can('faqs.update') && $user->can('faqs.manage_scholarship');
    }

    /**
     * Whether the user may write a record of the given category with the given ability
     * ("create" or "update"): the ability covers every category, manage_scholarship only "burs".
     */
    public static function canWriteCategory(User $user, string $ability, FaqCategory|string|null $category): bool
    {
        if ($user->can("faqs.{$ability}")) {
            return true;
        }

        $value = $category instanceof FaqCategory ? $category->value : $category;

        return $user->can('faqs.manage_scholarship') && $value === FaqCategory::Scholarship->value;
    }

    private function allowsRecord(User $user, string $ability, Model $record): bool
    {
        if ($user->can("faqs.{$ability}")) {
            return true;
        }

        return $record instanceof Faq
            && $user->can('faqs.manage_scholarship')
            && $record->category === FaqCategory::Scholarship;
    }
}
