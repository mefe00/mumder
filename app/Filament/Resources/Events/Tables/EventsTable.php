<?php

namespace App\Filament\Resources\Events\Tables;

use App\Filament\Actions\PreviewAction;
use App\Filament\Resources\Concerns\PublishTableTools;
use App\Filament\Tables\StatusColumn;
use App\Models\Event;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EventsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('media'))
            ->columns([
                ImageColumn::make('cover')
                    ->label('Kapak')
                    ->state(fn (Event $record): ?string => $record->coverUrl('480'))
                    ->square(),
                TextColumn::make('title')
                    ->label('Başlık')
                    ->searchable()
                    ->sortable()
                    ->limit(60),
                TextColumn::make('starts_at')
                    ->label('Başlangıç')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                TextColumn::make('location')
                    ->label('Yer')
                    ->placeholder('-')
                    ->limit(40),
                TextColumn::make('phase')
                    ->label('Zaman')
                    ->badge()
                    ->state(fn (Event $record): string => $record->hasEnded() ? 'Geçmiş' : 'Yaklaşan')
                    ->color(fn (string $state): string => $state === 'Geçmiş' ? 'gray' : 'info'),
                StatusColumn::make(),
                IconColumn::make('possible_duplicate')
                    ->label('Olası mükerrer')
                    ->state(fn (Event $record): bool => $record->possible_duplicate_of_id !== null)
                    ->icon(fn (bool $state) => $state ? Heroicon::OutlinedExclamationTriangle : null)
                    ->color('warning')
                    ->tooltip(fn (Event $record): ?string => $record->possible_duplicate_of_id !== null ? 'Başka bir kayıtla aynı olabilir' : null),
            ])
            ->defaultSort('starts_at', 'desc')
            ->filters([
                TernaryFilter::make('upcoming')
                    ->label('Yaklaşan / geçmiş')
                    ->placeholder('Hepsi')
                    ->trueLabel('Yaklaşan')
                    ->falseLabel('Geçmiş')
                    ->queries(
                        true: fn (Builder $query) => $query->scopes(['notEnded']),
                        false: fn (Builder $query) => $query->scopes(['ended']),
                        blank: fn (Builder $query) => $query,
                    ),
                PublishTableTools::stateFilter(),
                TernaryFilter::make('possible_duplicate')
                    ->label('Olası mükerrer')
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('possible_duplicate_of_id'),
                        false: fn (Builder $query) => $query->whereNull('possible_duplicate_of_id'),
                        blank: fn (Builder $query) => $query,
                    ),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                PreviewAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    ...PublishTableTools::bulkActions('events'),
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ]);
    }
}
