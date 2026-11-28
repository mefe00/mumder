<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum NavigationGroup: string implements HasLabel
{
    case Content = 'content';
    case Organization = 'organization';
    case Alumni = 'alumni';
    case Applications = 'applications';
    case Site = 'site';
    case System = 'system';

    public function getLabel(): string
    {
        return match ($this) {
            self::Content => 'İçerik',
            self::Organization => 'Kurumsal',
            self::Alumni => 'Mezunlar',
            self::Applications => 'Başvurular',
            self::Site => 'Site',
            self::System => 'Sistem',
        };
    }
}
