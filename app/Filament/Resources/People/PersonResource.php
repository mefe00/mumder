<?php

namespace App\Filament\Resources\People;

use App\Enums\NavigationGroup;
use App\Filament\Resources\People\Pages\CreatePerson;
use App\Filament\Resources\People\Pages\EditPerson;
use App\Filament\Resources\People\Pages\ListPeople;
use App\Filament\Resources\People\RelationManagers\MembershipsRelationManager;
use App\Filament\Resources\People\Schemas\PersonForm;
use App\Filament\Resources\People\Tables\PeopleTable;
use App\Models\Person;
use BackedEnum;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Collection;
use UnitEnum;

class PersonResource extends Resource
{
    protected static ?string $model = Person::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Organization;

    protected static ?int $navigationSort = 10;

    protected static ?string $modelLabel = 'Kişi';

    protected static ?string $pluralModelLabel = 'Kişiler';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return PersonForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PeopleTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            MembershipsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPeople::route('/'),
            'create' => CreatePerson::route('/create'),
            'edit' => EditPerson::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    /**
     * Permanent delete that refuses, with a clear message, people still referenced by a
     * board membership, a representation or an alumni record (the database restricts it anyway).
     */
    public static function forceDeleteAction(): ForceDeleteAction
    {
        return ForceDeleteAction::make()
            ->before(function (ForceDeleteAction $action, Person $record): void {
                if ($record->isReferenced()) {
                    self::notifyReferenced([$record->name]);

                    $action->cancel();
                }
            });
    }

    public static function forceDeleteBulkAction(): ForceDeleteBulkAction
    {
        return ForceDeleteBulkAction::make()
            ->before(function (ForceDeleteBulkAction $action, Collection $records): void {
                $referenced = $records->filter(fn (Person $person): bool => $person->isReferenced());

                if ($referenced->isNotEmpty()) {
                    self::notifyReferenced($referenced->pluck('name')->all());

                    $action->cancel();
                }
            });
    }

    /**
     * @param  array<int, string>  $names
     */
    private static function notifyReferenced(array $names): void
    {
        Notification::make()
            ->danger()
            ->title('Kalıcı silme yapılamadı')
            ->body(implode(', ', $names).' kurul görevi, temsilcilik veya mezun kaydında yer aldığı için kalıcı olarak silinemez. Önce bu kayıtları kaldırın; kişiyi çöp kutusunda bırakabilirsiniz.')
            ->persistent()
            ->send();
    }
}
