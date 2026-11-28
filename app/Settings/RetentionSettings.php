<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * How long applicant data is kept, in days, per kind of record (KVKK retention).
 * null means the period is not decided yet ({{KVKK_SAKLAMA_SURESI}}): nothing expires.
 */
class RetentionSettings extends Settings
{
    public ?int $contact_days;

    public ?int $donation_days;

    public ?int $membership_days;

    public ?int $scholarship_days;

    public static function group(): string
    {
        return 'retention';
    }

    /**
     * Retention in days for contact, donation, membership or scholarship records; null when not set.
     */
    public static function days(string $key): ?int
    {
        $days = app(self::class)->{"{$key}_days"} ?? null;

        return is_int($days) && $days > 0 ? $days : null;
    }
}
