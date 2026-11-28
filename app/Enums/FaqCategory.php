<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum FaqCategory: string implements HasLabel
{
    case Scholarship = 'burs';
    case Membership = 'uyelik';
    case Donation = 'bagis';

    public function getLabel(): string
    {
        return match ($this) {
            self::Scholarship => 'Burs',
            self::Membership => 'Üyelik',
            self::Donation => 'Bağış',
        };
    }
}
