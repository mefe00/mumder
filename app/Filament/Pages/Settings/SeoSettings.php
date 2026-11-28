<?php

namespace App\Filament\Pages\Settings;

use App\Enums\NavigationGroup;
use App\Filament\Pages\Settings\Concerns\ManagesSiteSettings;
use App\Settings\SeoSettings as SeoSettingsData;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class SeoSettings extends SettingsPage
{
    use ManagesSiteSettings;

    protected static string $settings = SeoSettingsData::class;

    protected static ?string $slug = 'settings/seo';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMagnifyingGlass;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Site;

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'SEO Ayarları';

    protected static ?string $title = 'SEO Ayarları';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Varsayılan SEO değerleri')
                ->description('Sayfasına özel SEO değeri girilmeyen içerikler bunları kullanır.')
                ->schema([
                    TextInput::make('title_suffix')
                        ->label('Başlık eki')
                        ->helperText('Sayfa başlığının sonuna eklenir: "Sayfa başlığı | MÜMDER".')
                        ->required()
                        ->maxLength(60),
                    Textarea::make('default_description')
                        ->label('Varsayılan açıklama')
                        ->rows(3)
                        ->maxLength(320)
                        ->columnSpanFull(),
                    FileUpload::make('default_og_image_path')
                        ->label('Varsayılan paylaşım görseli')
                        ->disk('public')
                        ->directory('settings')
                        ->visibility('public')
                        ->image()
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->maxSize(4096),
                ])->columns(2),
        ]);
    }
}
