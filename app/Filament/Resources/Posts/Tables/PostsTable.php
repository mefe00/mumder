<?php

namespace App\Filament\Resources\Posts\Tables;

use App\Enums\PostType;
use App\Filament\Actions\PreviewAction;
use App\Filament\Resources\Concerns\PublishTableTools;
use App\Filament\Tables\StatusColumn;
use App\Models\Post;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('media'))
            ->columns([
                ImageColumn::make('cover')
                    ->label('Kapak')
                    ->state(fn (Post $record): ?string => $record->coverUrl('480'))
                    ->square(),
                TextColumn::make('title')
                    ->label('Başlık')
                    ->searchable()
                    ->sortable()
                    ->limit(60),
                TextColumn::make('type')
                    ->label('Tür')
                    ->badge(),
                StatusColumn::make(),
                TextColumn::make('published_at')
                    ->label('Yayın tarihi')
                    ->dateTime('d.m.Y H:i')
                    ->placeholder('-')
                    ->sortable(),
                IconColumn::make('is_featured')
                    ->label('Manşette')
                    ->boolean(),
                IconColumn::make('possible_duplicate')
                    ->label('Olası mükerrer')
                    ->state(fn (Post $record): bool => $record->possible_duplicate_of_id !== null)
                    ->icon(fn (bool $state) => $state ? Heroicon::OutlinedExclamationTriangle : null)
                    ->color('warning')
                    ->tooltip(fn (Post $record): ?string => $record->possible_duplicate_of_id !== null ? 'Başka bir kayıtla aynı olabilir' : null),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('type')
                    ->label('Tür')
                    ->options(PostType::class),
                PublishTableTools::stateFilter(),
                TernaryFilter::make('is_featured')
                    ->label('Manşette'),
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
                    ...PublishTableTools::bulkActions('posts'),
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ]);
    }
}
