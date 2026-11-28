<?php

namespace App\Filament\Resources\Representatives\Tables;

use App\Enums\RepresentativeScope;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RepresentativesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('person'))
            ->columns([
                TextColumn::make('scope')
                    ->label('Kapsam')
                    ->badge(),
                TextColumn::make('location_name')
                    ->label('Yer')
                    ->searchable(),
                TextColumn::make('person.name')
                    ->label('Kişi')
                    ->searchable(),
                TextColumn::make('contact_phone')
                    ->label('Telefon')
                    ->placeholder('-'),
                TextColumn::make('contact_email')
                    ->label('E-posta')
                    ->placeholder('-'),
            ])
            ->reorderable('sort_order')
            ->defaultSort(fn (Builder $query) => $query->orderBy('scope')->orderBy('sort_order'))
            ->filters([
                SelectFilter::make('scope')
                    ->label('Kapsam')
                    ->options(RepresentativeScope::class),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ]);
    }
}
