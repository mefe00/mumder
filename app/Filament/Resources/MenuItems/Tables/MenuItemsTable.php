<?php

namespace App\Filament\Resources\MenuItems\Tables;

use App\Enums\MenuLocation;
use App\Models\MenuItem;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MenuItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // Siblings stay together so they can be dragged into order: menu, then parent, then manual order.
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['parent', 'page'])->orderBy('location')->orderBy('parent_id'))
            ->columns([
                TextColumn::make('label')
                    ->label('Etiket')
                    ->searchable(),
                TextColumn::make('location')
                    ->label('Konum')
                    ->badge(),
                TextColumn::make('parent.label')
                    ->label('Üst öğe')
                    ->placeholder('-'),
                TextColumn::make('target')
                    ->label('Hedef')
                    ->state(fn (MenuItem $record): ?string => $record->targetUrl())
                    ->placeholder('-'),
                IconColumn::make('is_button')
                    ->label('Buton')
                    ->boolean(),
            ])
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->filters([
                SelectFilter::make('location')
                    ->label('Konum')
                    ->options(MenuLocation::class),
                SelectFilter::make('parent_id')
                    ->label('Üst öğe')
                    ->options(fn (): array => MenuItem::query()
                        ->whereIn('id', MenuItem::query()->whereNotNull('parent_id')->select('parent_id'))
                        ->orderBy('label')
                        ->pluck('label', 'id')
                        ->all()),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
