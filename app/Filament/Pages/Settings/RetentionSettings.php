<?php

namespace App\Filament\Pages\Settings;

use App\Enums\NavigationGroup;
use App\Filament\Pages\Settings\Concerns\ManagesSiteSettings;
use App\Settings\RetentionSettings as RetentionSettingsData;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class RetentionSettings extends SettingsPage
{
    use ManagesSiteSettings;

    protected static string $settings = RetentionSettingsData::class;

    protected static ?string $slug = 'settings/retention';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Site;

    protected static ?int $navigationSort = 7;

    protected static ?string $navigationLabel = 'Saklama Süreleri';

    protected static ?string $title = 'Saklama Süreleri';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('KVKK saklama süreleri')
                ->description('Süresi dolan başvurular her gün otomatik ve kalıcı olarak silinir. Süre kurum ve hukukçu tarafından belirlenir ({{KVKK_SAKLAMA_SURESI}}); boş bırakılan tür için kayıtlar silinmez. Değişiklik yalnız yeni gelen başvurulara uygulanır.')
                ->columns(2)
                ->schema(array_map(
                    fn (string $name, string $label): TextInput => TextInput::make($name)
                        ->label($label)
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->maxValue(3650)
                        ->suffix('gün')
                        ->placeholder('{{KVKK_SAKLAMA_SURESI}}'),
                    ['contact_days', 'donation_days', 'membership_days', 'scholarship_days'],
                    ['İletişim mesajları', 'Bağış taahhütleri', 'Üyelik başvuruları', 'Burs başvuruları'],
                )),
        ]);
    }
}
