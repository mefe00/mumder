<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class SeoSettings extends Settings
{
    public string $title_suffix;

    public ?string $default_description;

    public ?string $default_og_image_path;

    public static function group(): string
    {
        return 'seo';
    }
}
