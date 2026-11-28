<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('seo.title_suffix', 'MÜMDER');
        $this->migrator->add('seo.default_description', null);
        $this->migrator->add('seo.default_og_image_path', null);
    }

    public function down(): void
    {
        $this->migrator->delete('seo.title_suffix');
        $this->migrator->delete('seo.default_description');
        $this->migrator->delete('seo.default_og_image_path');
    }
};
