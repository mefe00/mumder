<?php

use App\Settings\DonationSettings;
use App\Settings\FooterSettings;
use App\Settings\GeneralSettings;
use App\Settings\HomepageSettings;
use App\Settings\SeoSettings;
use App\Settings\SocialSettings;

it('ships the default LinkedIn address', function () {
    expect(app(SocialSettings::class)->linkedin)->toBe('https://www.linkedin.com/in/mumderorgtr');
});

it('stores placeholders literally', function () {
    expect(app(GeneralSettings::class)->org_full_name)->toBe('{{KURUM_TAM_UNVANI}}')
        ->and(app(GeneralSettings::class)->address)->toBe('{{KURUM_ADRESI}}')
        ->and(app(SocialSettings::class)->nsosyal)->toBe('{{NSOSYAL_LINKI}}');
});

it('ships the public benefit text with the 2019 decision date', function () {
    expect(app(HomepageSettings::class)->public_benefit_text)->toBe(
        "Derneğimiz, 5253 sayılı Dernekler Kanunu'nun 27. maddesi uyarınca 26.06.2019 tarih ve 1265 sayılı Cumhurbaşkanlığı Kararı ile kamu yararına çalışan dernek statüsündedir."
    );
});

it('shows every homepage section by default', function () {
    expect(app(HomepageSettings::class)->sections)->toBe([
        'slider' => true,
        'stats' => true,
        'latest_news' => true,
        'services' => true,
        'president' => true,
        'public_benefit' => true,
        'membership_band' => true,
        'welcome' => true,
        'events' => true,
        'gallery' => true,
        'alumni' => true,
        'partners' => true,
    ]);
});

it('has the remaining defaults', function () {
    expect(app(FooterSettings::class)->copyright_holder)->toBe('MÜMDER')
        ->and(app(SeoSettings::class)->title_suffix)->toBe('MÜMDER')
        ->and(app(DonationSettings::class)->bank_accounts)->toBe([]);
});

it('has no light logo until one is uploaded', function () {
    expect(app(GeneralSettings::class)->logo_light_path)->toBeNull();
});
