<?php

namespace App\Filament\Resources\Galleries;

use App\Enums\NavigationGroup;
use App\Filament\Resources\Galleries\Pages\CreateGallery;
use App\Filament\Resources\Galleries\Pages\EditGallery;
use App\Filament\Resources\Galleries\Pages\ListGalleries;
use App\Filament\Resources\Galleries\Pages\ViewGallery;
use App\Filament\Resources\Galleries\Schemas\GalleryForm;
use App\Filament\Resources\Galleries\Tables\GalleriesTable;
use App\Models\Gallery;
use App\Models\Post;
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

class GalleryResource extends Resource
{
    protected static ?string $model = Gallery::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Content;

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Galeri';

    protected static ?string $pluralModelLabel = 'Galeriler';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return GalleryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return GalleriesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGalleries::route('/'),
            'create' => CreateGallery::route('/create'),
            'view' => ViewGallery::route('/{record}'),
            'edit' => EditGallery::route('/{record}/edit'),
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

    /**
     * Permanent delete that refuses galleries a post still uses (trashed posts included): the
     * database would silently detach the gallery from them. The message names the posts.
     */
    public static function forceDeleteAction(): ForceDeleteAction
    {
        return ForceDeleteAction::make()
            ->before(function (ForceDeleteAction $action, Gallery $record): void {
                $posts = self::postTitlesUsing($record);

                if ($posts !== []) {
                    self::notifyReferenced([$record->title => $posts]);

                    $action->cancel();
                }
            });
    }

    public static function forceDeleteBulkAction(): ForceDeleteBulkAction
    {
        return ForceDeleteBulkAction::make()
            ->before(function (ForceDeleteBulkAction $action, Collection $records): void {
                $referenced = [];

                foreach ($records as $gallery) {
                    if (($posts = self::postTitlesUsing($gallery)) !== []) {
                        $referenced[$gallery->title] = $posts;
                    }
                }

                if ($referenced !== []) {
                    self::notifyReferenced($referenced);

                    $action->cancel();
                }
            });
    }

    /**
     * @return list<string>
     */
    private static function postTitlesUsing(Gallery $gallery): array
    {
        return Post::withTrashed()
            ->where('gallery_id', $gallery->getKey())
            ->orderBy('title')
            ->pluck('title')
            ->all();
    }

    /**
     * @param  array<string, list<string>>  $referenced  gallery title => titles of the posts using it
     */
    private static function notifyReferenced(array $referenced): void
    {
        $details = collect($referenced)
            ->map(fn (array $posts, string $gallery): string => $gallery.' ('.implode(', ', $posts).')')
            ->implode('; ');

        Notification::make()
            ->danger()
            ->title('Kalıcı silme yapılamadı')
            ->body($details.(count($referenced) > 1 ? ' galerileri' : ' galerisi').' haberlerde kullanıldığı için kalıcı olarak silinemez; önce haberlerden galeriyi kaldırın. Galeriyi çöp kutusunda bırakabilirsiniz.')
            ->persistent()
            ->send();
    }
}
