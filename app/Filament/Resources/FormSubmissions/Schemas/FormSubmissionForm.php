<?php

namespace App\Filament\Resources\FormSubmissions\Schemas;

use App\Enums\ApplicationStatus;
use App\Filament\Concerns\ApplicationTableParts;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Edit form: only the handling fields. The applicant's own data is never editable.
 */
class FormSubmissionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('İşlem')
                    ->schema([
                        Select::make('status')
                            ->label('Durum')
                            ->options(ApplicationStatus::class)
                            ->required()
                            ->native(false),
                        Select::make('assigned_to')
                            ->label('Atanan kişi')
                            ->options(fn (): array => ApplicationTableParts::assigneeOptions('form_submissions'))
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
