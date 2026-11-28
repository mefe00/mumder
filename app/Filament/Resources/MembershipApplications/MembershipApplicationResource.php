<?php

namespace App\Filament\Resources\MembershipApplications;

use App\Enums\NavigationGroup;
use App\Filament\Resources\MembershipApplications\Pages\EditMembershipApplication;
use App\Filament\Resources\MembershipApplications\Pages\ListMembershipApplications;
use App\Filament\Resources\MembershipApplications\Pages\ViewMembershipApplication;
use App\Filament\Resources\MembershipApplications\Schemas\MembershipApplicationForm;
use App\Filament\Resources\MembershipApplications\Schemas\MembershipApplicationInfolist;
use App\Filament\Resources\MembershipApplications\Tables\MembershipApplicationsTable;
use App\Models\MembershipApplication;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Membership applications from the public site. Applicant data: encrypted fields are masked,
 * every view, reveal and export is logged, and records can only be created by the public form.
 */
class MembershipApplicationResource extends Resource
{
    protected static ?string $model = MembershipApplication::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Applications;

    protected static ?int $navigationSort = 20;

    protected static ?string $modelLabel = 'Üyelik Başvurusu';

    protected static ?string $pluralModelLabel = 'Üyelik Başvuruları';

    // Applicant names and e-mail addresses must not surface in the panel's global search.
    protected static bool $isGloballySearchable = false;

    public static function form(Schema $schema): Schema
    {
        return MembershipApplicationForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return MembershipApplicationInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MembershipApplicationsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMembershipApplications::route('/'),
            'view' => ViewMembershipApplication::route('/{record}'),
            'edit' => EditMembershipApplication::route('/{record}/edit'),
        ];
    }

    /**
     * Encrypted fields the "Göster" action reveals.
     *
     * @return array<string, string> attribute => label
     */
    public static function revealFields(): array
    {
        $labels = ['phone' => 'Telefon', 'national_id' => 'T.C. kimlik no', 'address' => 'Adres'];

        return collect(MembershipApplication::ENCRYPTED_FIELDS)
            ->mapWithKeys(fn (string $field): array => [$field => $labels[$field] ?? $field])
            ->all();
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
