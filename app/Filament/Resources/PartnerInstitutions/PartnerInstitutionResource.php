<?php

namespace App\Filament\Resources\PartnerInstitutions;

use App\Enums\NavigationGroup;
use App\Filament\Resources\PartnerInstitutions\Pages\CreatePartnerInstitution;
use App\Filament\Resources\PartnerInstitutions\Pages\EditPartnerInstitution;
use App\Filament\Resources\PartnerInstitutions\Pages\ListPartnerInstitutions;
use App\Filament\Resources\PartnerInstitutions\Pages\ViewPartnerInstitution;
use App\Filament\Resources\PartnerInstitutions\Schemas\PartnerInstitutionForm;
use App\Filament\Resources\PartnerInstitutions\Tables\PartnerInstitutionsTable;
use App\Models\PartnerInstitution;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class PartnerInstitutionResource extends Resource
{
    protected static ?string $model = PartnerInstitution::class;

    protected static ?string $slug = 'partner-institutions';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Alumni;

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'Anlaşmalı Kurum';

    protected static ?string $pluralModelLabel = 'Anlaşmalı Kurumlar';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return PartnerInstitutionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PartnerInstitutionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPartnerInstitutions::route('/'),
            'create' => CreatePartnerInstitution::route('/create'),
            'view' => ViewPartnerInstitution::route('/{record}'),
            'edit' => EditPartnerInstitution::route('/{record}/edit'),
        ];
    }

    /**
     * Trashed records stay reachable by URL (to view or restore them).
     *
     * @return Builder<Model>
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
