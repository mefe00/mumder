<?php

namespace App\Filament\Resources\FormSubmissions\Tables;

use App\Enums\FormSubmissionType;
use App\Filament\Concerns\ApplicationTableParts;
use App\Filament\Exports\FormSubmissionExporter;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * No bulk actions: applicant data is handled record by record (permanent deletion included).
 */
class FormSubmissionsTable
{
    private const RESOURCE = 'form_submissions';

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('assignee'))
            ->columns([
                TextColumn::make('type')
                    ->label('Tür')
                    ->badge()
                    ->sortable(),
                TextColumn::make('data.name')
                    ->label('Ad')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->where('data->name', 'like', "%{$search}%")),
                TextColumn::make('email')
                    ->label('E-posta')
                    ->searchable(),
                ...ApplicationTableParts::columns(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('type')
                    ->label('Tür')
                    ->options(FormSubmissionType::class),
                ...ApplicationTableParts::filters(),
            ])
            ->headerActions([
                ApplicationTableParts::exportAction(self::RESOURCE, FormSubmissionExporter::class),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                ActionGroup::make([
                    ...ApplicationTableParts::recordActions(self::RESOURCE),
                    DeleteAction::make(),
                ]),
            ]);
    }
}
