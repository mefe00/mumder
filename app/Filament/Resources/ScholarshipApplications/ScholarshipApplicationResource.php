<?php

namespace App\Filament\Resources\ScholarshipApplications;

use App\Enums\NavigationGroup;
use App\Filament\Resources\ScholarshipApplications\Pages\EditScholarshipApplication;
use App\Filament\Resources\ScholarshipApplications\Pages\ListScholarshipApplications;
use App\Filament\Resources\ScholarshipApplications\Pages\ViewScholarshipApplication;
use App\Filament\Resources\ScholarshipApplications\Schemas\ScholarshipApplicationForm;
use App\Filament\Resources\ScholarshipApplications\Schemas\ScholarshipApplicationInfolist;
use App\Filament\Resources\ScholarshipApplications\Tables\ScholarshipApplicationsTable;
use App\Models\ScholarshipApplication;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Scholarship applications from the public site. Applicant data: encrypted fields are masked,
 * documents are private files, every view, reveal, download and export is logged, and records
 * can only be created by the public form.
 */
class ScholarshipApplicationResource extends Resource
{
    protected static ?string $model = ScholarshipApplication::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Applications;

    protected static ?int $navigationSort = 40;

    protected static ?string $modelLabel = 'Burs Başvurusu';

    protected static ?string $pluralModelLabel = 'Burs Başvuruları';

    // Applicant names and e-mail addresses must not surface in the panel's global search.
    protected static bool $isGloballySearchable = false;

    public static function form(Schema $schema): Schema
    {
        return ScholarshipApplicationForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ScholarshipApplicationInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ScholarshipApplicationsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListScholarshipApplications::route('/'),
            'view' => ViewScholarshipApplication::route('/{record}'),
            'edit' => EditScholarshipApplication::route('/{record}/edit'),
        ];
    }

    /**
     * Encrypted fields the "Göster" action reveals.
     *
     * @return array<string, string> attribute => label
     */
    public static function revealFields(): array
    {
        $labels = [
            'phone' => 'Telefon',
            'national_id' => 'T.C. kimlik no',
            'birth_date' => 'Doğum tarihi',
            'address' => 'Adres',
            'family_monthly_income' => 'Ailenin aylık geliri',
            'household_size' => 'Hane halkı sayısı',
            'family_details' => 'Aile bilgileri',
            'other_scholarship_details' => 'Diğer burs bilgileri',
        ];

        return collect(ScholarshipApplication::ENCRYPTED_FIELDS)
            ->mapWithKeys(fn (string $field): array => [$field => $labels[$field] ?? $field])
            ->all();
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
