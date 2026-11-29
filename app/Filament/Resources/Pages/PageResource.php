<?php

namespace App\Filament\Resources\Pages;

use App\Enums\NavigationGroup;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Filament\Resources\Pages\Pages\ViewPage;
use App\Filament\Resources\Pages\Schemas\PageForm;
use App\Filament\Resources\Pages\Tables\PagesTable;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\User;
use App\Policies\PagePolicy;
use BackedEnum;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Facades\Filament;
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

class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Site;

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Sayfa';

    protected static ?string $pluralModelLabel = 'Sayfalar';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return PageForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PagesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'view' => ViewPage::route('/{record}'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }

    /**
     * Whether the signed-in user is limited to the scholarship ("burs") section.
     */
    public static function isScholarshipOnly(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && PagePolicy::isScholarshipOnly($user);
    }

    /**
     * Lists (and reorders) only the scholarship section for scholarship-only users.
     *
     * @return Builder<Model>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        if (self::isScholarshipOnly()) {
            $query->whereIn($query->qualifyColumn('id'), Page::sectionIds(PagePolicy::SCHOLARSHIP_SECTION));
        }

        return $query;
    }

    /**
     * Trashed records stay reachable by URL (to view or restore them). The section scope is left
     * out on purpose: a page outside the user's section answers 403 from the policy.
     *
     * @return Builder<Model>
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return static::getModel()::query()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    /**
     * Permanent delete that refuses, with a clear message, pages that still have child pages
     * (trashed ones included) or menu items pointing at them: the database would silently detach those.
     */
    public static function forceDeleteAction(): ForceDeleteAction
    {
        return ForceDeleteAction::make()
            ->before(function (ForceDeleteAction $action, Page $record): void {
                if (self::isReferenced($record)) {
                    self::notifyReferenced([$record->title]);

                    $action->cancel();
                }
            });
    }

    public static function forceDeleteBulkAction(): ForceDeleteBulkAction
    {
        return ForceDeleteBulkAction::make()
            ->before(function (ForceDeleteBulkAction $action, Collection $records): void {
                $referenced = $records->filter(fn (Page $page): bool => self::isReferenced($page));

                if ($referenced->isNotEmpty()) {
                    self::notifyReferenced($referenced->pluck('title')->all());

                    $action->cancel();
                }
            });
    }

    private static function isReferenced(Page $page): bool
    {
        return Page::withTrashed()->where('parent_id', $page->getKey())->exists()
            || MenuItem::query()->where('page_id', $page->getKey())->exists();
    }

    /**
     * @param  array<int, string>  $titles
     */
    private static function notifyReferenced(array $titles): void
    {
        Notification::make()
            ->danger()
            ->title('Kalıcı silme yapılamadı')
            ->body(implode(', ', $titles).(count($titles) > 1 ? ' sayfalarının' : ' sayfasının').' alt sayfaları ya da menü bağlantıları var; önce onları kaldırın.')
            ->persistent()
            ->send();
    }
}
