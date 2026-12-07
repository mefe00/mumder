<?php

namespace App\Filament\Pages\Settings;

use App\Enums\NavigationGroup;
use App\Filament\Pages\Settings\Concerns\ManagesSiteSettings;
use App\Rules\SafeSvg;
use App\Settings\GeneralSettings as GeneralSettingsData;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class GeneralSettings extends SettingsPage
{
    use ManagesSiteSettings;

    protected static string $settings = GeneralSettingsData::class;

    protected static ?string $slug = 'settings/general';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Site;

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Genel Ayarlar';

    protected static ?string $title = 'Genel Ayarlar';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Kurum bilgileri')->schema([
                TextInput::make('org_full_name')
                    ->label('Kurumun tam unvanı')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                Textarea::make('address')
                    ->label('Adres')
                    ->required()
                    ->maxLength(500)
                    ->rows(3)
                    ->columnSpanFull(),
                TextInput::make('phone')
                    ->label('Telefon')
                    ->tel()
                    ->maxLength(32),
                TextInput::make('email')
                    ->label('E-posta')
                    ->email()
                    ->maxLength(255),
            ])->columns(2),
            Section::make('Başvuru bildirimleri')
                ->description('Her form için yetkili ekibin e-posta adresini girin. Bildirim, başvuru bilgileri yerine panel bağlantısı içerir.')
                ->columns(2)
                ->schema(array_map(
                    fn (string $name, string $label): TextInput => TextInput::make($name)->label($label)->email()->maxLength(191),
                    ['contact_notification_email', 'membership_notification_email', 'scholarship_notification_email', 'donation_notification_email'],
                    ['İletişim', 'Üyelik', 'Burs', 'Bağış taahhüdü'],
                )),
            Section::make('Logo ve simge')->schema([
                FileUpload::make('logo_path')
                    ->label('Logo (SVG, PNG veya WebP; beyaz zemin için)')
                    ->disk('public')
                    ->directory('settings')
                    ->visibility('public')
                    ->acceptedFileTypes(['image/svg+xml', 'image/png', 'image/webp'])
                    ->rules([new SafeSvg])
                    ->maxSize(2048),
                FileUpload::make('logo_light_path')
                    ->label('Açık renk logo (lacivert zemin için)')
                    ->helperText('Alt bilgideki lacivert zeminde kullanılır. Boş bırakılırsa orada yazı logosu gösterilir.')
                    ->disk('public')
                    ->directory('settings')
                    ->visibility('public')
                    ->acceptedFileTypes(['image/svg+xml', 'image/png', 'image/webp'])
                    ->rules([new SafeSvg])
                    ->maxSize(2048),
                FileUpload::make('favicon_path')
                    ->label('Favicon (PNG veya ICO)')
                    ->disk('public')
                    ->directory('settings')
                    ->visibility('public')
                    ->acceptedFileTypes(['image/png', 'image/x-icon', 'image/vnd.microsoft.icon'])
                    ->maxSize(512),
            ])->columns(2),
        ]);
    }
}
