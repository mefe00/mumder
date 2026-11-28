<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Support\Permissions;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates every permission and the five fixed roles. Safe to run repeatedly:
 * each role's permissions are re-synced to the matrix below.
 */
class RolesSeeder extends Seeder
{
    private const GUARD = 'web';

    /** Resources the editor manages and the viewer may read. */
    private const CONTENT_RESOURCES = [
        'posts', 'galleries', 'events', 'projects', 'pages', 'newsletters', 'documents', 'faqs',
        'services', 'stats', 'people', 'boards', 'representatives', 'alumni', 'alumni_stories',
        'partner_institutions', 'menu_items', 'redirects',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->createPermissions();

        foreach ($this->matrix() as $role => $permissions) {
            Role::findOrCreate($role, self::GUARD)->syncPermissions($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function createPermissions(): void
    {
        $existing = Permission::query()->where('guard_name', self::GUARD)->pluck('name')->all();
        $now = now();

        $rows = array_map(
            static fn (string $name): array => ['name' => $name, 'guard_name' => self::GUARD, 'created_at' => $now, 'updated_at' => $now],
            array_values(array_diff(Permissions::all(), $existing)),
        );

        if ($rows !== []) {
            Permission::query()->insert($rows);
        }
    }

    /**
     * Role to permission names. The super admin has none: Gate::before authorises everything.
     * form_submissions.* is deliberately given to no role; the super admin grants it on the roles screen.
     *
     * @return array<string, array<int, string>>
     */
    private function matrix(): array
    {
        $editor = [];
        $viewer = [];

        foreach (self::CONTENT_RESOURCES as $resource) {
            array_push($editor, ...Permissions::for($resource));
            array_push($viewer, "{$resource}.view_any", "{$resource}.view");
        }

        return [
            RoleName::SuperAdmin->value => [],
            RoleName::Editor->value => $editor,
            RoleName::ScholarshipCommittee->value => [
                'scholarship_applications.view_any', 'scholarship_applications.view',
                'scholarship_applications.update', 'scholarship_applications.export',
                ...Permissions::for('scholarship_periods'),
                'pages.view_any', 'pages.update_scholarship',
                'faqs.view_any', 'faqs.manage_scholarship',
            ],
            RoleName::MembershipOfficer->value => [
                'membership_applications.view_any', 'membership_applications.view',
                'membership_applications.update', 'membership_applications.export',
            ],
            RoleName::Viewer->value => $viewer,
        ];
    }
}
