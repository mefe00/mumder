<?php

use App\Enums\NavigationGroup;
use App\Filament\Pages\Settings\DonationSettings as DonationSettingsPage;
use App\Filament\Pages\Settings\FooterSettings as FooterSettingsPage;
use App\Filament\Pages\Settings\GeneralSettings as GeneralSettingsPage;
use App\Filament\Pages\Settings\HomepageSettings as HomepageSettingsPage;
use App\Filament\Pages\Settings\SeoSettings as SeoSettingsPage;
use App\Filament\Pages\Settings\SocialSettings as SocialSettingsPage;
use App\Settings\DonationSettings;
use App\Settings\GeneralSettings;
use App\Settings\HomepageSettings;
use App\Settings\SocialSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

const SETTINGS_URLS = [
    '/panel/settings/general' => GeneralSettingsPage::class,
    '/panel/settings/social' => SocialSettingsPage::class,
    '/panel/settings/donation' => DonationSettingsPage::class,
    '/panel/settings/homepage' => HomepageSettingsPage::class,
    '/panel/settings/footer' => FooterSettingsPage::class,
    '/panel/settings/seo' => SeoSettingsPage::class,
];

it('keeps every settings page away from the editor', function (string $url) {
    $this->actingAs(userWithRole('editor'))->get($url)->assertForbidden();
})->with(array_keys(SETTINGS_URLS));

it('lets the super admin open every settings page', function (string $url) {
    $this->actingAs(userWithRole('super_admin', mfa: true))->get($url)->assertOk();
})->with(array_keys(SETTINGS_URLS));

it('groups the settings pages under Site with Turkish titles', function () {
    foreach (SETTINGS_URLS as $page) {
        expect($page::getNavigationGroup())->toBe(NavigationGroup::Site)
            ->and($page::getNavigationLabel())->not->toBeEmpty();
    }

    expect(GeneralSettingsPage::getNavigationLabel())->toBe('Genel Ayarlar');
});

it('saves settings and records only the changed keys in the activity log', function () {
    $admin = userWithRole('super_admin', mfa: true);

    Livewire::actingAs($admin)->test(SocialSettingsPage::class)
        ->fillForm(['instagram' => 'https://www.instagram.com/mumder', 'nsosyal' => '{{NSOSYAL_LINKI}}'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(SocialSettings::class)->instagram)->toBe('https://www.instagram.com/mumder');

    $log = Activity::query()->latest('id')->first();

    expect($log)->not->toBeNull()
        ->and($log->log_name)->toBe('settings')
        ->and($log->causer_id)->toBe($admin->id)
        ->and($log->properties['attributes'])->toBe(['instagram' => 'https://www.instagram.com/mumder'])
        ->and($log->properties['old'])->toBe(['instagram' => null]);
});

it('writes no activity log when nothing changed', function () {
    Livewire::actingAs(userWithRole('super_admin', mfa: true))->test(SocialSettingsPage::class)
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Activity::query()->where('log_name', 'settings')->count())->toBe(0);
});

it('never logs encrypted settings keys', function () {
    // A future secret setting is listed in Settings::encrypted(); the page must leave it out of the log.
    $page = new class extends SocialSettingsPage
    {
        public static function redact(array $values): array
        {
            return self::withoutSecrets($values, ['x']);
        }
    };

    expect($page::redact(['x' => 'secret', 'youtube' => 'ok']))->toBe(['youtube' => 'ok']);
});

it('rejects unsafe social URLs', function () {
    Livewire::actingAs(userWithRole('super_admin', mfa: true))->test(SocialSettingsPage::class)
        ->fillForm(['facebook' => 'javascript:alert(1)'])
        ->call('save')
        ->assertHasFormErrors(['facebook']);
});

it('validates and normalizes bank account IBANs', function () {
    $admin = userWithRole('super_admin', mfa: true);

    $account = fn (string $iban) => [
        'bank_name' => 'Ziraat Bankası', 'branch' => 'Kızılay', 'account_holder' => 'MÜMDER',
        'iban' => $iban, 'currency' => 'TRY',
    ];

    Livewire::actingAs($admin)->test(DonationSettingsPage::class)
        ->fillForm(['bank_accounts' => [$account('TR330006100519786457841327')]])
        ->call('save')
        ->assertHasFormErrors();

    expect(app(DonationSettings::class)->bank_accounts)->toBe([]);

    Livewire::actingAs($admin)->test(DonationSettingsPage::class)
        ->fillForm(['bank_accounts' => [$account('tr33 0006 1005 1978 6457 8413 26')]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(DonationSettings::class)->bank_accounts[0]['iban'])->toBe('TR330006100519786457841326');
});

it('limits the president quote to 280 characters', function () {
    $page = Livewire::actingAs(userWithRole('super_admin', mfa: true))->test(HomepageSettingsPage::class);

    $page->fillForm(['president_quote' => str_repeat('a', 281)])->call('save')->assertHasFormErrors(['president_quote']);
    $page->fillForm(['president_quote' => str_repeat('a', 280)])->call('save')->assertHasNoFormErrors();

    expect(app(HomepageSettings::class)->president_quote)->toHaveLength(280);
});

it('rejects an unsafe SVG logo and accepts a clean one on the public disk', function () {
    Storage::fake('public');
    Storage::fake('local');
    $admin = userWithRole('super_admin', mfa: true);

    $bad = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
    $good = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1 1"><rect width="1" height="1"/></svg>');

    Livewire::actingAs($admin)->test(GeneralSettingsPage::class)
        ->fillForm(['logo_path' => $bad])
        ->call('save')
        ->assertHasFormErrors(['logo_path']);

    Livewire::actingAs($admin)->test(GeneralSettingsPage::class)
        ->fillForm(['logo_path' => $good])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(GeneralSettings::class)->logo_path)->toStartWith('settings/');
    Storage::disk('public')->assertExists(app(GeneralSettings::class)->logo_path);
});

it('accepts only JPEG and PNG as the default sharing image', function () {
    Storage::fake('public');
    Storage::fake('local');
    $admin = userWithRole('super_admin', mfa: true);

    ob_start();
    imagewebp(imagecreatetruecolor(1200, 630));
    $webp = UploadedFile::fake()->createWithContent('og.webp', (string) ob_get_clean());

    Livewire::actingAs($admin)->test(SeoSettingsPage::class)
        ->fillForm(['default_og_image_path' => $webp])
        ->call('save')
        ->assertHasFormErrors(['default_og_image_path']);

    Livewire::actingAs($admin)->test(SeoSettingsPage::class)
        ->fillForm(['default_og_image_path' => UploadedFile::fake()->image('og.png', 1200, 630)])
        ->call('save')
        ->assertHasNoFormErrors();
});

it('applies the SVG safety rule to the light logo and stores a clean one', function () {
    Storage::fake('public');
    Storage::fake('local');
    $admin = userWithRole('super_admin', mfa: true);

    $bad = UploadedFile::fake()->createWithContent('logo-light.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
    $good = UploadedFile::fake()->createWithContent('logo-light.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1 1"><rect width="1" height="1"/></svg>');

    Livewire::actingAs($admin)->test(GeneralSettingsPage::class)
        ->assertFormFieldExists('logo_light_path')
        ->fillForm(['logo_light_path' => $bad])
        ->call('save')
        ->assertHasFormErrors(['logo_light_path']);

    expect(app(GeneralSettings::class)->logo_light_path)->toBeNull();

    Livewire::actingAs($admin)->test(GeneralSettingsPage::class)
        ->fillForm(['logo_light_path' => $good])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(GeneralSettings::class)->logo_light_path)->toStartWith('settings/');
    Storage::disk('public')->assertExists(app(GeneralSettings::class)->logo_light_path);
});
