<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PostType: string implements HasColor, HasLabel
{
    case Haber = 'haber';
    case Duyuru = 'duyuru';

    public function getLabel(): string
    {
        return match ($this) {
            self::Haber => 'Haber',
            self::Duyuru => 'Duyuru',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Haber => 'primary',
            self::Duyuru => 'info',
        };
    }
}
