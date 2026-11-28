<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum FormSubmissionType: string implements HasLabel
{
    case Contact = 'iletisim';
    case Donation = 'bagis';

    public function getLabel(): string
    {
        return match ($this) {
            self::Contact => 'İletişim',
            self::Donation => 'Bağış taahhüdü',
        };
    }

    /**
     * Key of the matching retention period in RetentionSettings.
     */
    public function retentionKey(): string
    {
        return match ($this) {
            self::Contact => 'contact',
            self::Donation => 'donation',
        };
    }
}
