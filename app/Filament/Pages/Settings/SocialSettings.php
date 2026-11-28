<?php

namespace App\Filament\Pages\Settings;

use App\Enums\NavigationGroup;
use App\Filament\Pages\Settings\Concerns\ManagesSiteSettings;
use App\Rules\SafeUrlRule;
use App\Settings\SocialSettings as SocialSettingsData;
use BackedEnum;
use Closure;
use Filament\Forms\Components\TextInput;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class SocialSettings extends SettingsPage
{
    use ManagesSiteSettings;

    protected static string $settings = SocialSettingsData::class;

    protected static ?string $slug = 'settings/social';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShare;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Site;

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Sosyal Medya';

    protected static ?string $title = 'Sosyal Medya';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Hesap bağlantıları')
                ->description('Boş bırakılan bağlantı sitede gösterilmez. {{...}} biçimindeki değerler yer tutucudur; yayından önce gerçek adresle değiştirin.')
                ->schema(array_map(
                    fn (string $name, string $label): TextInput => TextInput::make($name)
                        ->label($label)
                        ->maxLength(255)
                        ->rules([fn (): Closure => self::urlOrPlaceholder()]),
                    ['instagram', 'facebook', 'linkedin', 'x', 'nsosyal', 'youtube'],
                    ['Instagram', 'Facebook', 'LinkedIn', 'X', 'NSosyal', 'YouTube'],
                ))
                ->columns(2),
        ]);
    }

    /**
     * Accepts a safe http(s) link or a literal {{PLACEHOLDER}}, so the shipped defaults can be saved untouched.
     */
    private static function urlOrPlaceholder(): Closure
    {
        $safeUrl = new SafeUrlRule;

        return function (string $attribute, mixed $value, Closure $fail) use ($safeUrl): void {
            if (is_string($value) && preg_match('/^\{\{[A-Z0-9_]+\}\}$/', $value) === 1) {
                return;
            }

            if (is_string($value) && preg_match('#^https?://#i', $value) !== 1) {
                $fail(':attribute alanı http:// veya https:// ile başlayan bir adres olmalıdır.');

                return;
            }

            $safeUrl->validate($attribute, $value, $fail);
        };
    }
}
