<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class HomepageSettings extends Settings
{
    public string $public_benefit_text;

    public ?string $president_name;

    public ?string $president_title;

    public ?string $president_quote;

    public ?string $president_photo_path;

    public ?string $president_photo_alt;

    // Visibility switches of the homepage sections (see SECTIONS).
    /** @phpstan-var array<string, bool> */
    public array $sections;

    /** @var array<string, string> section key => Turkish label */
    public const SECTIONS = [
        'slider' => 'Slider',
        'stats' => 'Rakamlar',
        'latest_news' => 'Son haberler',
        'services' => 'Hizmetler',
        'president' => 'Başkan mesajı',
        'public_benefit' => 'Kamu yararı',
        'membership_band' => 'Üyelik bandı',
        'welcome' => 'Karşılama ve hızlı erişim',
        'events' => 'Etkinlik kartı',
        'gallery' => 'Fotoğraflarla MÜMDER',
        'alumni' => 'Değerli Mezunlarımız',
        'partners' => 'İş birliği kurumları',
    ];

    public static function group(): string
    {
        return 'homepage';
    }
}
