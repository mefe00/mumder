<?php

namespace App\Filament\Resources\Alumni\Tables;

use App\Filament\Resources\Alumni\AlumnusResource;
use App\Models\Alumnus;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AlumniTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('person.media'))
            ->columns([
                ImageColumn::make('photo')
                    ->label('Fotoğraf')
                    ->state(fn (Alumnus $record): ?string => $record->person->photoUrl('480'))
                    ->circular(),
                TextColumn::make('person.name')
                    ->label('Ad Soyad')
                    ->searchable(),
                TextColumn::make('faculty')
                    ->label('Fakülte')
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('graduation_year')
                    ->label('Mezuniyet yılı')
                    ->placeholder('-'),
                TextColumn::make('current_position')
                    ->label('Güncel görev')
                    ->limit(40)
                    ->placeholder('-'),
                IconColumn::make('is_featured')
                    ->label('Öne çıkan')
                    ->boolean(),
            ])
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->filters([
                SelectFilter::make('faculty')
                    ->label('Fakülte')
                    ->options(fn (): array => Alumnus::query()
                        ->whereNotNull('faculty')
                        ->where('faculty', '!=', '')
                        ->distinct()
                        ->orderBy('faculty')
                        ->pluck('faculty', 'faculty')
                        ->all()),
                TernaryFilter::make('is_featured')
                    ->label('Öne çıkan'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
                AlumnusResource::forceDeleteAction(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    AlumnusResource::forceDeleteBulkAction(),
                ]),
            ]);
    }
}
