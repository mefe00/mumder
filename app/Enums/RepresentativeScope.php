<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum RepresentativeScope: string implements HasLabel
{
    case Province = 'il';
    case Country = 'ulke';

    public function getLabel(): string
    {
        return match ($this) {
            self::Province => 'İl',
            self::Country => 'Ülke',
        };
    }
}
