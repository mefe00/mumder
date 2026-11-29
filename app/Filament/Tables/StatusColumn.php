<?php

namespace App\Filament\Tables;

use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;

class StatusColumn
{
    private const LABELS = [
        'draft' => 'Taslak',
        'scheduled' => 'Zamanlanmış',
        'published' => 'Yayında',
    ];

    private const COLORS = [
        'draft' => 'gray',
        'scheduled' => 'warning',
        'published' => 'success',
    ];

    /**
     * Badge showing the publish state of a record that uses the Publishable trait.
     */
    public static function make(): TextColumn
    {
        return TextColumn::make('status')
            ->label('Durum')
            ->badge()
            ->state(fn (Model $record): string => self::stateFor($record))
            ->formatStateUsing(fn (string $state): string => self::LABELS[$state] ?? $state)
            ->color(fn (string $state): string => self::COLORS[$state] ?? 'gray');
    }

    public static function stateFor(Model $record): string
    {
        return method_exists($record, 'publishState') ? $record->publishState() : 'draft';
    }
}
