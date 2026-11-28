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
