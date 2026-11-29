<?php

namespace App\Policies;

use App\Filament\Exports\FormSubmissionExporter;
use App\Filament\Exports\MembershipApplicationExporter;
use App\Filament\Exports\ScholarshipApplicationExporter;
use App\Models\User;
use Filament\Actions\Exports\Models\Export;
use Filament\Facades\Filament;

/**
 * Downloading an export file. Filament's download route sits outside the panel middleware, so
 * the checks the panel would make are repeated here on every download: the file belongs to the
 * user who started it, the account can still enter the panel, two-step login is set up where it is
 * required, and the user still holds the export permission of the resource the export came from.
 *
 * AppServiceProvider keeps the super admin bypass away from this policy: a super admin may download
 * their own exports only, and an inactive account cannot download anything.
 */
class ExportPolicy
{
    /** @var array<class-string, string> exporter => permission resource */
    private const EXPORTER_RESOURCES = [
        FormSubmissionExporter::class => 'form_submissions',
        MembershipApplicationExporter::class => 'membership_applications',
        ScholarshipApplicationExporter::class => 'scholarship_applications',
    ];

    public function view(User $user, Export $export): bool
    {
        $resource = self::EXPORTER_RESOURCES[$export->exporter] ?? null;

        if ($resource === null || (int) $export->getAttribute('user_id') !== $user->getKey()) {
            return false;
        }

        $panel = Filament::getPanel('panel');

        if (! $user->canAccessPanel($panel)) {
            return false;
        }

        if ($user->requiresMultiFactor() && blank($user->getAppAuthenticationSecret())) {
            return false;
        }

        return $user->can("{$resource}.export");
    }
}
