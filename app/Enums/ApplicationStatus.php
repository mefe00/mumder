<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ApplicationStatus: string implements HasLabel
{
    case New = 'yeni';
    case InProgress = 'islemde';
    case Done = 'tamamlandi';
    case Rejected = 'reddedildi';

    public function getLabel(): string
    {
        return match ($this) {
            self::New => 'Yeni',
            self::InProgress => 'İşlemde',
            self::Done => 'Tamamlandı',
            self::Rejected => 'Reddedildi',
        };
    }
}
