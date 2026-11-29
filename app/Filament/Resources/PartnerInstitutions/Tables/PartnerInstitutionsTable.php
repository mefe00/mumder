<?php

namespace App\Filament\Resources\PartnerInstitutions\Tables;

use App\Models\PartnerInstitution;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PartnerInstitutionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('media'))
            ->columns([
                ImageColumn::make('logo')
                    ->label('Logo')
                    ->state(fn (PartnerInstitution $record): ?string => $record->logoUrl('480'))
                    ->imageHeight(40)
                    ->extraImgAttributes(['class' => 'object-contain']),
                TextColumn::make('name')
                    ->label('Kurum')
                    ->searchable()
                    ->limit(60),
                TextColumn::make('category')
                    ->label('Kategori')
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('valid_until')
                    ->label('Geçerlilik')
                    ->date('d.m.Y')
                    ->placeholder('Süresiz'),
                TextColumn::make('expired')
                    ->label('Süre')
                    ->badge()
                    ->color('danger')
                    ->state(fn (PartnerInstitution $record): ?string => $record->isExpired() ? 'Süresi doldu' : null),
            ])
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->filters([
                SelectFilter::make('category')
                    ->label('Kategori')
                    ->options(fn (): array => array_combine(PartnerInstitution::categories(), PartnerInstitution::categories())),
                TernaryFilter::make('expired')
                    ->label('Süresi dolmuş')
                    ->queries(
                        true: fn (Builder $query) => $query->scopes('expired'),
                        false: fn (Builder $query) => $query->scopes('active'),
                        blank: fn (Builder $query) => $query,
                    ),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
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
