<?php

namespace App\Filament\Resources\Pages\Tables;

use App\Enums\PageTemplate;
use App\Filament\Actions\PreviewAction;
use App\Filament\Resources\Concerns\PublishTableTools;
use App\Filament\Tables\StatusColumn;
use App\Models\Page;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('parent'))
            ->columns([
                TextColumn::make('title')
                    ->label('Başlık')
                    ->searchable()
                    ->limit(60),
                TextColumn::make('path')
                    ->label('Yol')
                    ->state(fn (Page $record): string => $record->path()),
                TextColumn::make('template')
                    ->label('Şablon')
                    ->badge(),
                StatusColumn::make(),
            ])
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->filters([
                SelectFilter::make('template')
                    ->label('Şablon')
                    ->options(PageTemplate::class),
                SelectFilter::make('parent_id')
                    ->label('Üst sayfa')
                    ->options(fn (): array => Page::query()
                        ->whereIn('id', Page::query()->whereNotNull('parent_id')->select('parent_id'))
                        ->orderBy('title')
                        ->pluck('title', 'id')
                        ->all()),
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
                    ...PublishTableTools::bulkActions('pages'),
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ]);
    }
}
