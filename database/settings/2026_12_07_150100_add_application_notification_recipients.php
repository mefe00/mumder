<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        foreach (['contact', 'membership', 'scholarship', 'donation'] as $type) {
            $this->migrator->add("general.{$type}_notification_email", null);
        }
    }

    public function down(): void
    {
        foreach (['contact', 'membership', 'scholarship', 'donation'] as $type) {
            $this->migrator->delete("general.{$type}_notification_email");
        }
    }
};
