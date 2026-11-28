<?php

namespace App\Filament\Resources\ScholarshipPeriods;

use App\Enums\NavigationGroup;
use App\Filament\Resources\ScholarshipPeriods\Pages\CreateScholarshipPeriod;
use App\Filament\Resources\ScholarshipPeriods\Pages\EditScholarshipPeriod;
use App\Filament\Resources\ScholarshipPeriods\Pages\ListScholarshipPeriods;
use App\Filament\Resources\ScholarshipPeriods\Schemas\ScholarshipPeriodForm;
use App\Filament\Resources\ScholarshipPeriods\Tables\ScholarshipPeriodsTable;
use App\Models\ScholarshipPeriod;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ScholarshipPeriodResource extends Resource
{
    protected static ?string $model = ScholarshipPeriod::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Applications;

    protected static ?int $navigationSort = 30;

    protected static ?string $modelLabel = 'Burs Dönemi';

    protected static ?string $pluralModelLabel = 'Burs Dönemleri';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return ScholarshipPeriodForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ScholarshipPeriodsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListScholarshipPeriods::route('/'),
            'create' => CreateScholarshipPeriod::route('/create'),
            'edit' => EditScholarshipPeriod::route('/{record}/edit'),
        ];
    }
}
