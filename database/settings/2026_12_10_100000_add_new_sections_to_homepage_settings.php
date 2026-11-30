<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /** @var list<string> */
    private const NEW_SECTIONS = ['welcome', 'events', 'gallery', 'alumni', 'partners'];

    public function up(): void
    {
        // The stored JSON object is handed over decoded as stdClass, so it is cast back to an array.
        $this->migrator->update('homepage.sections', function (array|object $sections): array {
            $sections = (array) $sections;

            foreach (self::NEW_SECTIONS as $key) {
                $sections[$key] ??= true;
            }

            return $sections;
        });
    }

    public function down(): void
    {
        $this->migrator->update('homepage.sections', function (array|object $sections): array {
            return array_diff_key((array) $sections, array_flip(self::NEW_SECTIONS));
        });
    }
};
