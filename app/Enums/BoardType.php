<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum BoardType: string implements HasColor, HasLabel
{
    case Board = 'kurul';
    case Commission = 'komisyon';
    case List = 'liste';

    public function getLabel(): string
    {
        return match ($this) {
            self::Board => 'Kurul',
            self::Commission => 'Komisyon',
            self::List => 'Liste',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Board => 'primary',
            self::Commission => 'info',
            self::List => 'gray',
        };
    }
}
