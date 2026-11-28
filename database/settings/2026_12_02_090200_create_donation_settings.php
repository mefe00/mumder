<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('donation.bank_accounts', []);
    }

    public function down(): void
    {
        $this->migrator->delete('donation.bank_accounts');
    }
};
