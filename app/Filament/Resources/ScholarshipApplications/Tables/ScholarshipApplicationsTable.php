<?php

namespace App\Filament\Resources\ScholarshipApplications\Tables;

use App\Filament\Concerns\ApplicationTableParts;
use App\Filament\Exports\ScholarshipApplicationExporter;
use App\Filament\Resources\ScholarshipApplications\ScholarshipApplicationResource;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipPeriod;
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
 * Encrypted fields are neither listed nor searchable.
 */
class ScholarshipApplicationsTable
{
    private const RESOURCE = 'scholarship_applications';

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['assignee', 'period']))
            ->columns([
                TextColumn::make('full_name')
                    ->label('Ad soyad')
                    ->state(fn (ScholarshipApplication $record): string => $record->fullName())
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(['first_name', 'last_name']),
                TextColumn::make('faculty')
                    ->label('Fakülte')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('class_year')
                    ->label('Sınıf')
                    ->sortable(),
                TextColumn::make('gpa')
                    ->label('Not ortalaması')
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),
                TextColumn::make('period.title')
                    ->label('Dönem')
                    ->sortable(),
                ...ApplicationTableParts::columns(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                ...ApplicationTableParts::filters(),
                SelectFilter::make('scholarship_period_id')
                    ->label('Dönem')
                    ->options(fn (): array => ScholarshipPeriod::query()->orderByDesc('opens_at')->pluck('title', 'id')->all()),
                SelectFilter::make('faculty')
                    ->label('Fakülte')
                    ->options(fn (): array => self::distinct('faculty')),
                SelectFilter::make('class_year')
                    ->label('Sınıf')
                    ->options(fn (): array => self::distinct('class_year')),
            ])
            ->headerActions([
                ApplicationTableParts::exportAction(self::RESOURCE, ScholarshipApplicationExporter::class),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                ActionGroup::make([
                    ApplicationTableParts::revealAction(ScholarshipApplicationResource::revealFields()),
                    ...ApplicationTableParts::recordActions(self::RESOURCE),
                    DeleteAction::make(),
                ]),
            ]);
    }

    /**
     * @return array<int|string, int|string>
     */
    private static function distinct(string $column): array
    {
        return ScholarshipApplication::query()
            ->distinct()
            ->orderBy($column)
            ->pluck($column, $column)
            ->all();
    }
}
