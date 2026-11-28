<?php

namespace App\Filament\Pages\Settings;

use App\Enums\NavigationGroup;
use App\Filament\Pages\Settings\Concerns\ManagesSiteSettings;
use App\Settings\HomepageSettings as HomepageSettingsData;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class HomepageSettings extends SettingsPage
{
    use ManagesSiteSettings;

    protected static string $settings = HomepageSettingsData::class;

    protected static ?string $slug = 'settings/homepage';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Site;

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Ana Sayfa Ayarları';

    protected static ?string $title = 'Ana Sayfa Ayarları';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Bölümler')
                ->description('Kapalı bölüm ana sayfada gösterilmez.')
                ->schema(array_map(
                    fn (string $key, string $label): Toggle => Toggle::make("sections.{$key}")->label($label)->default(true),
                    array_keys(HomepageSettingsData::SECTIONS),
                    array_values(HomepageSettingsData::SECTIONS),
                ))
                ->columns(3),
            Section::make('Kamu yararı')->schema([
                Textarea::make('public_benefit_text')
                    ->label('Kamu yararı metni')
                    ->required()
                    ->rows(3)
                    ->maxLength(1000)
                    ->columnSpanFull(),
            ]),
            Section::make('Başkan mesajı')->schema([
                TextInput::make('president_name')->label('Ad soyad')->maxLength(120),
                TextInput::make('president_title')->label('Unvan')->maxLength(120),
                Textarea::make('president_quote')
                    ->label('Alıntı')
                    ->helperText('En fazla 280 karakter.')
                    ->rows(3)
                    ->maxLength(280)
                    ->columnSpanFull(),
                FileUpload::make('president_photo_path')
                    ->label('Fotoğraf')
                    ->disk('public')
                    ->directory('settings')
                    ->visibility('public')
                    ->image()
                    ->imageEditor()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(8192)
                    ->live(),
                TextInput::make('president_photo_alt')
                    ->label('Fotoğraf alternatif metni')
                    ->helperText('Görseli görmeyen ziyaretçiler için kısa bir açıklama.')
                    ->maxLength(160)
                    ->required(fn (Get $get): bool => filled($get('president_photo_path'))),
            ])->columns(2),
        ]);
    }
}
