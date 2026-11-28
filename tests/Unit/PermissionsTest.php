<?php

use App\Support\Permissions;

it('builds resource.ability names', function () {
    expect(Permissions::for('posts'))->toContain('posts.view_any', 'posts.publish', 'posts.export')
        ->toHaveCount(count(Permissions::ABILITIES));
});

it('includes the special permissions', function () {
    expect(Permissions::all())->toContain('pages.update_scholarship', 'faqs.manage_scholarship', 'settings.update');
});

it('lists super-admin-only permissions that nobody can be assigned', function () {
    expect(Permissions::superAdminOnly())->toBe([
        'form_submissions.delete', 'form_submissions.force_delete',
        'membership_applications.delete', 'membership_applications.force_delete',
        'scholarship_applications.delete', 'scholarship_applications.force_delete',
    ]);
    expect(Permissions::assignable())->not->toContain('form_submissions.delete')
        ->toContain('form_submissions.view_any');
});

it('never offers super-admin-only areas for assignment', function () {
    foreach (['consent_texts', 'users', 'roles', 'activity_log', 'settings'] as $resource) {
        expect(array_intersect(Permissions::for($resource), Permissions::assignable()))->toBe([]);
    }

    expect(Permissions::assignable())->toContain('posts.update', 'pages.update_scholarship', 'form_submissions.view_any');
});

it('lists the permissions that expose applicant data', function () {
    expect(Permissions::applicantDataViewing())->toBe([
        'form_submissions.view_any', 'form_submissions.view',
        'membership_applications.view_any', 'membership_applications.view',
        'scholarship_applications.view_any', 'scholarship_applications.view',
    ]);
});
