<?php

namespace App\Filament\Resources\Faqs;

use App\Enums\FaqCategory;
use App\Enums\NavigationGroup;
use App\Filament\Resources\Faqs\Pages\CreateFaq;
use App\Filament\Resources\Faqs\Pages\EditFaq;
use App\Filament\Resources\Faqs\Pages\ListFaqs;
use App\Filament\Resources\Faqs\Pages\ViewFaq;
use App\Filament\Resources\Faqs\Schemas\FaqForm;
use App\Filament\Resources\Faqs\Tables\FaqsTable;
use App\Models\Faq;
use App\Models\User;
use App\Policies\FaqPolicy;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class FaqResource extends Resource
{
    protected static ?string $model = Faq::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Content;

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'Sıkça Sorulan Soru';

    protected static ?string $pluralModelLabel = 'Sıkça Sorulan Sorular';

    protected static ?string $recordTitleAttribute = 'question';

    public static function form(Schema $schema): Schema
    {
        return FaqForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FaqsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFaqs::route('/'),
            'create' => CreateFaq::route('/create'),
            'view' => ViewFaq::route('/{record}'),
            'edit' => EditFaq::route('/{record}/edit'),
        ];
    }

    /**
     * Whether the signed-in user is limited to the scholarship ("burs") category.
     */
    public static function isScholarshipOnly(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && FaqPolicy::isScholarshipOnly($user);
    }

    /**
     * Lists (and reorders) only the "burs" category for scholarship-only users.
     *
     * @return Builder<Model>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        if (self::isScholarshipOnly()) {
            $query->where('category', FaqCategory::Scholarship->value);
        }

        return $query;
    }

    /**
     * Trashed records stay reachable by URL (to view or restore them). The category scope is
     * left out on purpose: a record outside the user's category answers 403 from the policy.
     *
     * @return Builder<Model>
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return static::getModel()::query()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
