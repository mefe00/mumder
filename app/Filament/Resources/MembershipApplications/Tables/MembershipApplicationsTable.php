<?php

namespace App\Filament\Resources\MembershipApplications\Tables;

use App\Filament\Concerns\ApplicationTableParts;
use App\Filament\Exports\MembershipApplicationExporter;
use App\Filament\Resources\MembershipApplications\MembershipApplicationResource;
use App\Models\MembershipApplication;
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
class MembershipApplicationsTable
{
    private const RESOURCE = 'membership_applications';

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('assignee'))
            ->columns([
                TextColumn::make('full_name')
                    ->label('Ad soyad')
                    ->state(fn (MembershipApplication $record): string => $record->fullName())
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(['first_name', 'last_name']),
                TextColumn::make('email')
                    ->label('E-posta')
                    ->searchable(),
                TextColumn::make('faculty')
                    ->label('Fakülte')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('graduation_year')
                    ->label('Mezuniyet yılı')
                    ->sortable(),
                ...ApplicationTableParts::columns(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                ...ApplicationTableParts::filters(),
                SelectFilter::make('faculty')
                    ->label('Fakülte')
                    ->options(fn (): array => self::distinct('faculty')),
                SelectFilter::make('graduation_year')
                    ->label('Mezuniyet yılı')
                    ->options(fn (): array => self::distinct('graduation_year', descending: true)),
            ])
            ->headerActions([
                ApplicationTableParts::exportAction(self::RESOURCE, MembershipApplicationExporter::class),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                ActionGroup::make([
                    ApplicationTableParts::revealAction(MembershipApplicationResource::revealFields()),
                    ...ApplicationTableParts::recordActions(self::RESOURCE),
                    DeleteAction::make(),
                ]),
            ]);
    }

    /**
     * @return array<int|string, int|string>
     */
    private static function distinct(string $column, bool $descending = false): array
    {
        return MembershipApplication::query()
            ->whereNotNull($column)
            ->distinct()
            ->orderBy($column, $descending ? 'desc' : 'asc')
            ->pluck($column, $column)
            ->all();
    }
}
