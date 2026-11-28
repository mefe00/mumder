<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ProjectStatus: string implements HasColor, HasLabel
{
    case Running = 'yuruyor';
    case Completed = 'tamamlandi';
    case OnHold = 'askida';

    public function getLabel(): string
    {
        return match ($this) {
            self::Running => 'Yürüyor',
            self::Completed => 'Tamamlandı',
            self::OnHold => 'Askıda',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Running => 'success',
            self::Completed => 'primary',
            self::OnHold => 'warning',
        };
    }
}
