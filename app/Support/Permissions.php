<?php

namespace App\Support;

/**
 * Single source of truth for permission names ("{resource}.{ability}").
 */
final class Permissions
{
    public const RESOURCES = [
        'posts', 'galleries', 'events', 'projects', 'pages', 'newsletters', 'documents', 'faqs',
        'services', 'stats', 'people', 'boards', 'representatives', 'alumni', 'alumni_stories',
        'partner_institutions', 'menu_items', 'redirects', 'consent_texts', 'form_submissions',
        'membership_applications', 'scholarship_periods', 'scholarship_applications', 'users',
        'roles', 'activity_log', 'settings',
    ];

    public const ABILITIES = [
        'view_any', 'view', 'create', 'update', 'delete', 'restore', 'force_delete', 'publish', 'export',
    ];

    public const SPECIAL = ['pages.update_scholarship', 'faqs.manage_scholarship'];

    /** Resources whose records may only be deleted by the super admin. */
    private const SUPER_ADMIN_ONLY_RESOURCES = ['form_submissions', 'membership_applications', 'scholarship_applications'];

    /**
     * @return array<int, string>
     */
    public static function for(string $resource): array
    {
        return array_map(static fn (string $ability): string => "{$resource}.{$ability}", self::ABILITIES);
    }

    /**
     * Every permission name that exists, including the super-admin-only ones.
     *
     * @return array<int, string>
     */
    public static function all(): array
    {
        $permissions = [];

        foreach (self::RESOURCES as $resource) {
            array_push($permissions, ...self::for($resource));
        }

        return [...$permissions, ...self::SPECIAL];
    }

    /**
     * Permissions that can never be assigned to a role; only the super admin
     * (through the Gate::before bypass) may use them. The roles screen hides them.
     *
     * @return array<int, string>
     */
    public static function superAdminOnly(): array
    {
        $permissions = [];

        foreach (self::SUPER_ADMIN_ONLY_RESOURCES as $resource) {
            array_push($permissions, "{$resource}.delete", "{$resource}.force_delete");
        }

        return $permissions;
    }

    /**
     * Permissions that may be assigned to roles.
     *
     * @return array<int, string>
     */
    public static function assignable(): array
    {
        return array_values(array_diff(self::all(), self::superAdminOnly()));
    }
}
