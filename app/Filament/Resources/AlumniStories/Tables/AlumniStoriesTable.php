<?php

namespace App\Filament\Resources\AlumniStories\Tables;

use App\Filament\Actions\PreviewAction;
use App\Filament\Resources\Concerns\PublishTableTools;
use App\Filament\Tables\StatusColumn;
use App\Models\AlumniStory;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AlumniStoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['media', 'alumnus.person']))
            ->columns([
                ImageColumn::make('cover')
                    ->label('Kapak')
                    ->state(fn (AlumniStory $record): ?string => $record->coverUrl('480'))
                    ->square(),
                TextColumn::make('title')
                    ->label('Başlık')
                    ->searchable()
                    ->sortable()
                    ->limit(60),
                TextColumn::make('alumnus.person.name')
                    ->label('Mezun')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas(
                        'alumnus.person',
                        fn (Builder $person) => $person->where('name', 'like', '%'.addcslashes($search, '%_\\').'%'),
                    )),
                StatusColumn::make(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                PublishTableTools::stateFilter(),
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
                    ...PublishTableTools::bulkActions('alumni_stories'),
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ]);
    }
}
