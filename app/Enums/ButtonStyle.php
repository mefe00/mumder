<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ButtonStyle: string implements HasLabel
{
    case Outline = 'outline';
    case Solid = 'solid';

    public function getLabel(): string
    {
        return match ($this) {
            self::Outline => 'Çerçeveli',
            self::Solid => 'Dolu',
        };
    }
}
