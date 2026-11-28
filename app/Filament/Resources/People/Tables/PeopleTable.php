<?php

namespace App\Filament\Resources\People\Tables;

use App\Filament\Resources\People\PersonResource;
use App\Models\Board;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PeopleTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('memberships'))
            ->columns([
                SpatieMediaLibraryImageColumn::make('photo')
                    ->label('Fotoğraf')
                    ->collection('photo')
                    ->circular(),
                TextColumn::make('name')
                    ->label('Ad Soyad')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('title')
                    ->label('Unvan')
                    ->searchable()
                    ->placeholder('-'),
                IconColumn::make('is_founder')
                    ->label('Kurucu')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('memberships_count')
                    ->label('Görev sayısı')
                    ->sortable(),
            ])
            ->defaultSort('name')
            ->filters([
                TernaryFilter::make('is_founder')
                    ->label('Kurucu'),
                SelectFilter::make('board')
                    ->label('Kurul')
                    ->options(fn (): array => Board::query()->ordered()->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereHas('memberships', fn (Builder $memberships) => $memberships->where('board_id', $data['value']))
                        : $query),
                Filter::make('without_photo')
                    ->label('Fotoğrafı yok')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereDoesntHave(
                        'media',
                        fn (Builder $media) => $media->where('collection_name', 'photo'),
                    )),
                Filter::make('empty_bio')
                    ->label('Biyografisi boş')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereRaw(
                        "REGEXP_REPLACE(COALESCE(bio, ''), '<[^>]*>|&nbsp;|[[:space:]]', '') = ''",
                    )),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                RestoreAction::make(),
                PersonResource::forceDeleteAction(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    PersonResource::forceDeleteBulkAction(),
                ]),
            ]);
    }
}
