<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ConsentType: string implements HasLabel
{
    case Contact = 'iletisim';
    case Membership = 'uyelik';
    case Donation = 'bagis';
    case Scholarship = 'burs';
    case Cookie = 'cerez';

    public function retentionKey(): ?string
    {
        return match ($this) {
            self::Contact => 'contact',
            self::Membership => 'membership',
            self::Donation => 'donation',
            self::Scholarship => 'scholarship',
            self::Cookie => null,
        };
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Contact => 'İletişim',
            self::Membership => 'Üyelik',
            self::Donation => 'Bağış',
            self::Scholarship => 'Burs',
            self::Cookie => 'Çerez',
        };
    }
}
