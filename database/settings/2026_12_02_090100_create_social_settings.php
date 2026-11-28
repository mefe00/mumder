<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('social.instagram', null);
        $this->migrator->add('social.facebook', null);
        $this->migrator->add('social.linkedin', 'https://www.linkedin.com/in/mumderorgtr');
        $this->migrator->add('social.x', null);
        $this->migrator->add('social.nsosyal', '{{NSOSYAL_LINKI}}');
        $this->migrator->add('social.youtube', null);
    }

    public function down(): void
    {
        foreach (['instagram', 'facebook', 'linkedin', 'x', 'nsosyal', 'youtube'] as $name) {
            $this->migrator->delete("social.{$name}");
        }
    }
};
