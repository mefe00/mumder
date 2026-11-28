<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Machine names of the fixed panel roles ("roles.name"); labels are shown in the UI.
 */
enum RoleName: string implements HasLabel
{
    case SuperAdmin = 'super_admin';
    case Editor = 'editor';
    case ScholarshipCommittee = 'burs_komisyonu';
    case MembershipOfficer = 'uyelik_sorumlusu';
    case Viewer = 'izleyici';

    public function getLabel(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Süper Admin',
            self::Editor => 'Editör',
            self::ScholarshipCommittee => 'Burs Komisyonu',
            self::MembershipOfficer => 'Üyelik Sorumlusu',
            self::Viewer => 'İzleyici',
        };
    }

    /**
     * Turkish label for a stored role name; unknown names are returned unchanged.
     */
    public static function labelFor(string $name): string
    {
        return self::tryFrom($name)?->getLabel() ?? $name;
    }
}
