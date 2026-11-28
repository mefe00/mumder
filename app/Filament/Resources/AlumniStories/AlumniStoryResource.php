<?php

namespace App\Filament\Resources\AlumniStories;

use App\Enums\NavigationGroup;
use App\Filament\Resources\AlumniStories\Pages\CreateAlumniStory;
use App\Filament\Resources\AlumniStories\Pages\EditAlumniStory;
use App\Filament\Resources\AlumniStories\Pages\ListAlumniStories;
use App\Filament\Resources\AlumniStories\Pages\ViewAlumniStory;
use App\Filament\Resources\AlumniStories\Schemas\AlumniStoryForm;
use App\Filament\Resources\AlumniStories\Tables\AlumniStoriesTable;
use App\Models\AlumniStory;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class AlumniStoryResource extends Resource
{
    protected static ?string $model = AlumniStory::class;

    protected static ?string $slug = 'alumni-stories';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Alumni;

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Mezun Hikâyesi';

    protected static ?string $pluralModelLabel = 'Mezun Hikâyeleri';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return AlumniStoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AlumniStoriesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAlumniStories::route('/'),
            'create' => CreateAlumniStory::route('/create'),
            'view' => ViewAlumniStory::route('/{record}'),
            'edit' => EditAlumniStory::route('/{record}/edit'),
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
