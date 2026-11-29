<?php

namespace App\Filament\Resources\Boards;

use App\Enums\NavigationGroup;
use App\Filament\Resources\Boards\Pages\CreateBoard;
use App\Filament\Resources\Boards\Pages\EditBoard;
use App\Filament\Resources\Boards\Pages\ListBoards;
use App\Filament\Resources\Boards\RelationManagers\MembersRelationManager;
use App\Filament\Resources\Boards\Schemas\BoardForm;
use App\Filament\Resources\Boards\Tables\BoardsTable;
use App\Models\Board;
use App\Models\Page;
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

class BoardResource extends Resource
{
    protected static ?string $model = Board::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Organization;

    protected static ?int $navigationSort = 20;

    protected static ?string $modelLabel = 'Kurul';

    protected static ?string $pluralModelLabel = 'Kurullar';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return BoardForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BoardsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            MembersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBoards::route('/'),
            'create' => CreateBoard::route('/create'),
            'edit' => EditBoard::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    /**
     * Permanent delete that refuses, with a clear message, boards that still have members (the
     * database would cascade them away) or that a board page is bound to (trashed pages included).
     */
    public static function forceDeleteAction(): ForceDeleteAction
    {
        return ForceDeleteAction::make()
            ->before(function (ForceDeleteAction $action, Board $record): void {
                if (self::isInUse($record)) {
                    self::notifyInUse([$record->name]);

                    $action->cancel();
                }
            });
    }

    public static function forceDeleteBulkAction(): ForceDeleteBulkAction
    {
        return ForceDeleteBulkAction::make()
            ->before(function (ForceDeleteBulkAction $action, Collection $records): void {
                $inUse = $records->filter(fn (Board $board): bool => self::isInUse($board));

                if ($inUse->isNotEmpty()) {
                    self::notifyInUse($inUse->pluck('name')->all());

                    $action->cancel();
                }
            });
    }

    private static function isInUse(Board $board): bool
    {
        return $board->members()->exists()
            || Page::withTrashed()->where('template_options->board_id', $board->getKey())->exists();
    }

    /**
     * @param  array<int, string>  $names
     */
    private static function notifyInUse(array $names): void
    {
        $body = count($names) > 1
            ? ' kurullarının üyeleri var ya da bir sayfa bu kurullara bağlı; önce üyeleri kaldırın ve sayfaların kurulunu değiştirin. Kurulları çöp kutusunda bırakabilirsiniz.'
            : ' kurulunun üyeleri var ya da bir sayfa bu kurula bağlı; önce üyeleri kaldırın ve sayfanın kurulunu değiştirin. Kurulu çöp kutusunda bırakabilirsiniz.';

        Notification::make()
            ->danger()
            ->title('Kalıcı silme yapılamadı')
            ->body(implode(', ', $names).$body)
            ->persistent()
            ->send();
    }
}
