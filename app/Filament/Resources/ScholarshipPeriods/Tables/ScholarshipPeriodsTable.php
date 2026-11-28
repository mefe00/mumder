<?php

namespace App\Filament\Resources\ScholarshipPeriods\Tables;

use App\Models\ScholarshipPeriod;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

class ScholarshipPeriodsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Başlık')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('opens_at')
                    ->label('Açılış')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                TextColumn::make('closes_at')
                    ->label('Kapanış')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                TextColumn::make('is_open')
                    ->label('Durum')
                    ->badge()
                    ->state(fn (ScholarshipPeriod $record): string => $record->isOpen() ? 'Açık' : 'Kapalı')
                    ->color(fn (string $state): string => $state === 'Açık' ? 'success' : 'gray'),
                TextColumn::make('applications_count')
                    ->label('Başvuru sayısı')
                    ->counts('applications')
                    ->sortable(),
            ])
            ->defaultSort('opens_at', 'desc')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->before(function (DeleteAction $action, ScholarshipPeriod $record): void {
                        if ($record->applications()->exists()) {
                            self::refuse();
                            $action->halt();
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->before(function (DeleteBulkAction $action, Collection $records): void {
                            if ($records->contains(fn (ScholarshipPeriod $period): bool => $period->applications()->exists())) {
                                self::refuse();
                                $action->halt();
                            }
                        }),
                ]),
            ]);
    }

    private static function refuse(): void
    {
        Notification::make()
            ->danger()
            ->title('Dönem silinemedi')
            ->body('Başvurusu olan burs dönemi silinemez. Başvurular saklama süresi sonunda silindiğinde dönem de silinebilir.')
            ->send();
    }
}
