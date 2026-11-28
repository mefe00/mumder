<?php

namespace App\Filament\Pages\Settings;

use App\Enums\NavigationGroup;
use App\Filament\Pages\Settings\Concerns\ManagesSiteSettings;
use App\Rules\Iban;
use App\Settings\DonationSettings as DonationSettingsData;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class DonationSettings extends SettingsPage
{
    use ManagesSiteSettings;

    protected static string $settings = DonationSettingsData::class;

    protected static ?string $slug = 'settings/donation';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Site;

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Banka Hesapları';

    protected static ?string $title = 'Banka Hesapları';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Bağış ve burs hesapları')
                ->description('Burs sayfasında ve bağış bölümünde gösterilir. IBAN boşluklu yazılabilir; boşluksuz ve büyük harfle saklanır.')
                ->schema([
                    Repeater::make('bank_accounts')
                        ->label('Hesaplar')
                        ->addActionLabel('Hesap ekle')
                        ->defaultItems(0)
                        ->itemLabel(fn (array $state): ?string => $state['bank_name'] ?? null)
                        ->schema([
                            TextInput::make('bank_name')->label('Banka')->required()->maxLength(120),
                            TextInput::make('branch')->label('Şube')->maxLength(120),
                            TextInput::make('account_holder')->label('Hesap sahibi')->required()->maxLength(160),
                            TextInput::make('iban')
                                ->label('IBAN')
                                ->required()
                                ->maxLength(40)
                                ->rules([new Iban])
                                ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? Iban::normalize($state) : null),
                            Select::make('currency')
                                ->label('Para birimi')
                                ->options(['TRY' => 'TRY', 'USD' => 'USD', 'EUR' => 'EUR'])
                                ->default('TRY')
                                ->required(),
                        ])
                        ->columns(2)
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
