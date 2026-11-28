<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('general.org_full_name', '{{KURUM_TAM_UNVANI}}');
        $this->migrator->add('general.logo_path', null);
        $this->migrator->add('general.favicon_path', null);
        $this->migrator->add('general.address', '{{KURUM_ADRESI}}');
        $this->migrator->add('general.phone', null);
        $this->migrator->add('general.email', null);
    }

    public function down(): void
    {
        foreach (['org_full_name', 'logo_path', 'favicon_path', 'address', 'phone', 'email'] as $name) {
            $this->migrator->delete("general.{$name}");
        }
    }
};
