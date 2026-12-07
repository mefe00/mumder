<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class GeneralSettings extends Settings
{
    public string $org_full_name;

    public ?string $logo_path;

    public ?string $logo_light_path;

    public ?string $favicon_path;

    public string $address;

    public ?string $phone;

    public ?string $email;

    public ?string $contact_notification_email;

    public ?string $membership_notification_email;

    public ?string $scholarship_notification_email;

    public ?string $donation_notification_email;

    public static function group(): string
    {
        return 'general';
    }
}
