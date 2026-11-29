<?php

use App\Filament\Exports\FormSubmissionExporter;
use App\Filament\Exports\MembershipApplicationExporter;
use App\Models\User;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

function exportOf(User $owner, string $exporter = FormSubmissionExporter::class): Export
{
    $export = new Export;
    $export->user()->associate($owner);
    $export->exporter = $exporter;
    $export->file_disk = 'local';
    $export->file_name = 'dosya';
    $export->total_rows = 1;
    $export->save();
    Storage::disk('local')->put($export->getFileDirectory().'/0000000000000001.csv', "a;b\n1;2\n");

    return $export;
}

function exportUrl(Export $export): string
{
    return URL::signedRoute('filament.exports.download', ['authGuard' => 'web', 'export' => $export, 'format' => 'csv'], absolute: false);
}

function exporter(array $permissions = ['form_submissions.export'], bool $mfa = false): User
{
    $user = userWithRole('editor', mfa: $mfa);
    $user->givePermissionTo($permissions);

    return $user;
}

beforeEach(fn () => Storage::fake('local'));

it('lets the user who started an export download it', function () {
    $user = exporter();

    $this->actingAs($user)->get(exportUrl(exportOf($user)))->assertOk();
});

it('forbids downloading the export of another user', function () {
    $owner = exporter();
    $other = exporter();

    $this->actingAs($other)->get(exportUrl(exportOf($owner)))->assertForbidden();
});

it('forbids even a super admin from downloading the export of another user', function () {
    $owner = exporter();
    $admin = userWithRole('super_admin', mfa: true);

    $this->actingAs($admin)->get(exportUrl(exportOf($owner)))->assertForbidden();
});

it('lets a super admin download their own export', function () {
    $admin = userWithRole('super_admin', mfa: true);

    $this->actingAs($admin)->get(exportUrl(exportOf($admin)))->assertOk();
});

it('forbids downloading once the account was deactivated', function () {
    $user = exporter();
    $export = exportOf($user);
    $user->update(['is_active' => false]);

    $this->actingAs($user->fresh())->get(exportUrl($export))->assertForbidden();
});

it('forbids downloading once the user has no role any more', function () {
    $user = exporter();
    $export = exportOf($user);
    $user->syncRoles([]);

    $this->actingAs($user->fresh())->get(exportUrl($export))->assertForbidden();
});

it('forbids downloading once the export permission was taken away', function () {
    $user = exporter();
    $export = exportOf($user);
    $user->revokePermissionTo('form_submissions.export');

    $this->actingAs($user->fresh())->get(exportUrl($export))->assertForbidden();
});

it('needs the export permission of the resource the export belongs to', function () {
    $user = exporter(['form_submissions.export']);

    $this->actingAs($user)->get(exportUrl(exportOf($user, MembershipApplicationExporter::class)))->assertForbidden();
});

it('forbids an export of an unknown exporter', function () {
    $user = exporter();

    $this->actingAs($user)->get(exportUrl(exportOf($user, 'App\\Filament\\Exports\\Missing')))->assertForbidden();
});

it('forbids downloading while two-step login is required but not set up', function () {
    $user = exporter(['form_submissions.export', 'form_submissions.view_any'], mfa: false);
    $export = exportOf($user);

    $this->actingAs($user)->get(exportUrl($export))->assertForbidden();

    $user->forceFill(['app_authentication_secret' => 'JBSWY3DPEHPK3PXP'])->save();

    $this->actingAs($user->fresh())->get(exportUrl($export))->assertOk();
});
