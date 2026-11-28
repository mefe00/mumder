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

    /** Resources whose every permission stays with the super admin (never assignable to a role). */
    private const SUPER_ADMIN_ONLY_AREAS = ['consent_texts', 'users', 'roles', 'activity_log', 'settings'];

    /** Applicant-data resources: whoever may list or open them must use MFA. */
    private const APPLICANT_DATA_RESOURCES = ['form_submissions', 'membership_applications', 'scholarship_applications'];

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
     * Permissions that may be assigned to roles: everything except the permanent-delete permissions
     * and the whole of consent_texts, users, roles, activity_log and settings (SPEC §3: super admin only;
     * a role that could edit users or roles could promote itself to super admin).
     *
     * @return array<int, string>
     */
    public static function assignable(): array
    {
        $areas = [];

        foreach (self::SUPER_ADMIN_ONLY_AREAS as $resource) {
            array_push($areas, ...self::for($resource));
        }

        return array_values(array_diff(self::all(), self::superAdminOnly(), $areas));
    }

    /**
     * Permissions that expose applicant data; holding any of them makes MFA mandatory.
     *
     * @return array<int, string>
     */
    public static function applicantDataViewing(): array
    {
        $permissions = [];

        foreach (self::APPLICANT_DATA_RESOURCES as $resource) {
            array_push($permissions, "{$resource}.view_any", "{$resource}.view");
        }

        return $permissions;
    }
}
