<?php

namespace App\Policies;

use App\Models\Page;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * "pages.{ability}" covers every page. Without it, "pages.update_scholarship" lets the Burs Komisyonu
 * view and edit the pages of the scholarship ("burs") section only. Creating, deleting and publishing
 * have no scholarship permission, so they stay with the roles that hold the plain permission.
 */
class PagePolicy extends ResourcePolicy
{
    public const SCHOLARSHIP_SECTION = 'burs';

    protected string $resource = 'pages';

    public function view(User $user, Model $record): bool
    {
        return $this->allowsRecord($user, 'view', $record);
    }

    public function update(User $user, Model $record): bool
    {
        return $this->allowsRecord($user, 'update', $record);
    }

    /**
     * Users limited to the scholarship section: they hold update_scholarship but not pages.update.
     * The resource scopes its query and locks the structural fields for them.
     */
    public static function isScholarshipOnly(User $user): bool
    {
        return ! $user->can('pages.update') && $user->can('pages.update_scholarship');
    }

    private function allowsRecord(User $user, string $ability, Model $record): bool
    {
        if ($user->can("pages.{$ability}")) {
            return true;
        }

        return $record instanceof Page
            && $user->can('pages.update_scholarship')
            && $record->isInSection(self::SCHOLARSHIP_SECTION);
    }
}
