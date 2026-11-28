<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add(
            'homepage.public_benefit_text',
            "Derneğimiz, 5253 sayılı Dernekler Kanunu'nun 27. maddesi uyarınca 26.06.2019 tarih ve 1265 sayılı Cumhurbaşkanlığı Kararı ile kamu yararına çalışan dernek statüsündedir.",
        );
        $this->migrator->add('homepage.president_name', null);
        $this->migrator->add('homepage.president_title', null);
        $this->migrator->add('homepage.president_quote', null);
        $this->migrator->add('homepage.president_photo_path', null);
        $this->migrator->add('homepage.president_photo_alt', null);
        $this->migrator->add('homepage.sections', [
            'slider' => true,
            'stats' => true,
            'latest_news' => true,
            'services' => true,
            'president' => true,
            'public_benefit' => true,
            'membership_band' => true,
        ]);
    }

    public function down(): void
    {
        foreach ([
            'public_benefit_text', 'president_name', 'president_title', 'president_quote',
            'president_photo_path', 'president_photo_alt', 'sections',
        ] as $name) {
            $this->migrator->delete("homepage.{$name}");
        }
    }
};
