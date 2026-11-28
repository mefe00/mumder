<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('footer.footer_text', null);
        $this->migrator->add('footer.copyright_holder', 'MÜMDER');
    }

    public function down(): void
    {
        $this->migrator->delete('footer.footer_text');
        $this->migrator->delete('footer.copyright_holder');
    }
};
