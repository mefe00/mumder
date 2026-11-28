<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum DocumentCategory: string implements HasLabel
{
    case Charter = 'tuzuk';
    case ActivityReport = 'faaliyet_raporu';
    case PublicBenefit = 'kamu_yarari_belgesi';
    case PressKit = 'basin_kiti';
    case Other = 'diger';

    public function getLabel(): string
    {
        return match ($this) {
            self::Charter => 'Tüzük',
            self::ActivityReport => 'Faaliyet Raporu',
            self::PublicBenefit => 'Kamu Yararı Belgesi',
            self::PressKit => 'Logo ve Basın Kiti',
            self::Other => 'Diğer',
        };
    }
}
