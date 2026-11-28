<?php

namespace App\Filament\Resources\ScholarshipApplications\Schemas;

use App\Enums\ApplicationStatus;
use App\Filament\Concerns\ApplicationTableParts;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Edit form: the applicant's data as read-only entries (encrypted fields masked), then the handling
 * fields. The page saves nothing but the handling fields, whatever the request carries.
 */
class ScholarshipApplicationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                ...ScholarshipApplicationInfolist::details(),
                Section::make('İşlem')
                    ->schema([
                        Select::make('status')
                            ->label('Durum')
                            ->options(ApplicationStatus::class)
                            ->required()
                            ->native(false),
                        Select::make('assigned_to')
                            ->label('Atanan kişi')
                            ->options(fn (): array => ApplicationTableParts::assigneeOptions('scholarship_applications'))
                            ->searchable()
                            ->native(false),
                        Textarea::make('internal_note')
                            ->label('İç not')
                            ->helperText('Başvuru sahibine gösterilmez.')
                            ->rows(5)
                            ->maxLength(2000),
                    ]),
            ]);
    }
}
