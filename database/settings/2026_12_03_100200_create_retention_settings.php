<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // null = not decided yet ("{{KVKK_SAKLAMA_SURESI}}"): records are kept until a period is set.
        $this->migrator->add('retention.contact_days', null);
        $this->migrator->add('retention.donation_days', null);
        $this->migrator->add('retention.membership_days', null);
        $this->migrator->add('retention.scholarship_days', null);
    }

    public function down(): void
    {
        $this->migrator->delete('retention.contact_days');
        $this->migrator->delete('retention.donation_days');
        $this->migrator->delete('retention.membership_days');
        $this->migrator->delete('retention.scholarship_days');
    }
};
