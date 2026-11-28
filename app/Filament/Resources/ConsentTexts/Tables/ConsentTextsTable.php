<?php

namespace App\Filament\Resources\ConsentTexts\Tables;

use App\Enums\ConsentType;
use App\Filament\Resources\ConsentTexts\ConsentTextResource;
use App\Models\ConsentText;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * No delete and no bulk actions: KVKK texts are never removed or edited in bulk.
 */
class ConsentTextsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('type')
                    ->label('Tür')
                    ->badge()
                    ->sortable(),
                TextColumn::make('version')
                    ->label('Sürüm')
                    ->sortable(),
                TextColumn::make('state')
                    ->label('Durum')
                    ->badge()
                    ->state(fn (ConsentText $record): string => $record->isPublished() ? 'Yayında' : 'Taslak')
                    ->color(fn (string $state): string => $state === 'Yayında' ? 'success' : 'gray'),
                TextColumn::make('published_at')
                    ->label('Yayın tarihi')
                    ->dateTime('d.m.Y H:i')
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('type')
                    ->label('Tür')
                    ->options(ConsentType::class),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                ConsentTextResource::publishAction(),
                ConsentTextResource::newVersionAction(),
            ]);
    }
}
