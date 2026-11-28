<?php

namespace App\Filament\Pages\Settings;

use App\Enums\NavigationGroup;
use App\Filament\Pages\Settings\Concerns\ManagesSiteSettings;
use App\Settings\FooterSettings as FooterSettingsData;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class FooterSettings extends SettingsPage
{
    use ManagesSiteSettings;

    protected static string $settings = FooterSettingsData::class;

    protected static ?string $slug = 'settings/footer';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Site;

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Alt Bilgi';

    protected static ?string $title = 'Alt Bilgi';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Sayfa altı')->schema([
                Textarea::make('footer_text')
                    ->label('Alt bilgi metni')
                    ->rows(3)
                    ->maxLength(500)
                    ->columnSpanFull(),
                TextInput::make('copyright_holder')
                    ->label('Telif sahibi')
                    ->required()
                    ->maxLength(120),
            ])->columns(2),
        ]);
    }
}
