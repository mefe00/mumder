<?php

namespace App\Filament\Resources\Alumni;

use App\Enums\NavigationGroup;
use App\Filament\Resources\Alumni\Pages\CreateAlumnus;
use App\Filament\Resources\Alumni\Pages\EditAlumnus;
use App\Filament\Resources\Alumni\Pages\ListAlumni;
use App\Filament\Resources\Alumni\Pages\ViewAlumnus;
use App\Filament\Resources\Alumni\Schemas\AlumnusForm;
use App\Filament\Resources\Alumni\Tables\AlumniTable;
use App\Models\Alumnus;
use BackedEnum;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Collection;
use UnitEnum;

class AlumnusResource extends Resource
{
    protected static ?string $model = Alumnus::class;

    protected static ?string $slug = 'alumni';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Alumni;

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Mezun';

    protected static ?string $pluralModelLabel = 'Değerli Mezunlarımız';

    public static function form(Schema $schema): Schema
    {
        return AlumnusForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AlumniTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAlumni::route('/'),
            'create' => CreateAlumnus::route('/create'),
            'view' => ViewAlumnus::route('/{record}'),
            'edit' => EditAlumnus::route('/{record}/edit'),
        ];
    }

    public static function getRecordTitle(?Model $record): ?string
    {
        return $record instanceof Alumnus ? $record->person->name : null;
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

    /**
     * Permanent delete that refuses, with a clear message, alumni who still have stories
     * (trashed stories included; the database restricts it anyway).
     */
    public static function forceDeleteAction(): ForceDeleteAction
    {
        return ForceDeleteAction::make()
            ->before(function (ForceDeleteAction $action, Alumnus $record): void {
                if ($record->isReferenced()) {
                    self::notifyReferenced([$record->person->name]);

                    $action->cancel();
                }
            });
    }

    public static function forceDeleteBulkAction(): ForceDeleteBulkAction
    {
        return ForceDeleteBulkAction::make()
            ->before(function (ForceDeleteBulkAction $action, Collection $records): void {
                $referenced = $records->filter(fn (Alumnus $alumnus): bool => $alumnus->isReferenced());

                if ($referenced->isNotEmpty()) {
                    self::notifyReferenced($referenced->map(fn (Alumnus $alumnus): string => $alumnus->person->name)->all());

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
            ->body(implode(', ', $names).' için mezun hikâyesi bulunduğu için kalıcı olarak silinemez. Önce hikâyeleri kaldırın; mezunu çöp kutusunda bırakabilirsiniz.')
            ->persistent()
            ->send();
    }
}
