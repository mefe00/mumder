<?php

use App\Enums\PageTemplate;
use App\Models\Page;
use App\Settings\HomepageSettings;

beforeEach(fn () => $this->withoutVite());

function presidentSettings(): void
{
    $settings = app(HomepageSettings::class);
    $settings->president_name = 'Prof. Dr. Örnek Başkan';
    $settings->president_title = 'Yönetim Kurulu Başkanı';
    $settings->president_quote = 'Birlikte daha güçlüyüz.';
    $settings->president_photo_path = 'settings/baskan.jpg';
    $settings->save();
}

function presidentPage(string $slug): Page
{
    $parent = Page::factory()->published()->create(['title' => 'Hakkımızda', 'slug' => 'hakkimizda', 'template' => PageTemplate::Default]);

    return Page::factory()->published()->create(['title' => 'Sayfa', 'slug' => $slug, 'parent_id' => $parent->id, 'template' => PageTemplate::Default]);
}

it('gives the president message page the name, title and photo from the settings', function () {
    presidentSettings();
    presidentPage('baskandan-mesaj');

    $this->get('/hakkimizda/baskandan-mesaj')->assertOk()->assertViewIs('pages.page.default')
        ->assertViewHas('president', fn (array $president) => $president['name'] === 'Prof. Dr. Örnek Başkan'
            && $president['title'] === 'Yönetim Kurulu Başkanı'
            && str_ends_with((string) $president['photoUrl'], 'settings/baskan.jpg')
            && array_key_exists('url', $president));
});

it('gives the president message page a null president while the settings are empty', function () {
    presidentPage('baskandan-mesaj');

    $this->get('/hakkimizda/baskandan-mesaj')->assertOk()->assertViewHas('president', null);
});

it('does not give another default page a president', function () {
    presidentSettings();
    presidentPage('vizyon-misyon');

    $response = $this->get('/hakkimizda/vizyon-misyon')->assertOk()->assertViewIs('pages.page.default');

    expect(array_key_exists('president', $response->original->getData()))->toBeFalse();
});
