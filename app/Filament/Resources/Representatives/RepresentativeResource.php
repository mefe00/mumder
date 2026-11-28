<?php

namespace App\Filament\Resources\Representatives;

use App\Enums\NavigationGroup;
use App\Filament\Resources\Representatives\Pages\CreateRepresentative;
use App\Filament\Resources\Representatives\Pages\EditRepresentative;
use App\Filament\Resources\Representatives\Pages\ListRepresentatives;
use App\Filament\Resources\Representatives\Schemas\RepresentativeForm;
use App\Filament\Resources\Representatives\Tables\RepresentativesTable;
use App\Models\Representative;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class RepresentativeResource extends Resource
{
    protected static ?string $model = Representative::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Organization;

    protected static ?int $navigationSort = 30;

    protected static ?string $modelLabel = 'Temsilcilik';

    protected static ?string $pluralModelLabel = 'Temsilcilikler';

    protected static ?string $recordTitleAttribute = 'location_name';

    public static function form(Schema $schema): Schema
    {
        return RepresentativeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RepresentativesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRepresentatives::route('/'),
            'create' => CreateRepresentative::route('/create'),
            'edit' => EditRepresentative::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
