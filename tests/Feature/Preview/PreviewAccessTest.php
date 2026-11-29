<?php

use App\Models\Page;
use App\Models\Redirect;
use Database\Seeders\BoardsSeeder;
use Database\Seeders\SiteStructureSeeder;

it('serves the previews in local and testing', function (string $env, string $path) {
    app()->detectEnvironment(fn () => $env);

    $this->get($path)->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
})->with(['local', 'testing'])->with([
    '/_onizleme/yon-a',
    '/_onizleme/yon-b',
    '/_onizleme/yon-a/yonetim-kurulu',
    '/_onizleme/yon-b/yonetim-kurulu',
    '/_onizleme/cerceve/375?yol=/_onizleme/yon-a',
    '/_onizleme/cerceve/1920?yol=/_onizleme/yon-b/yonetim-kurulu',
]);

it('is a 404 outside local and testing', function (string $env, string $path) {
    app()->detectEnvironment(fn () => $env);

    $this->get($path)->assertNotFound();
})->with(['production', 'staging'])->with([
    '/_onizleme/yon-a',
    '/_onizleme/yon-a/yonetim-kurulu',
    '/_onizleme/cerceve/375?yol=/_onizleme/yon-a',
]);

it('rejects unknown directions, widths and frame targets', function (string $path) {
    $this->get($path)->assertNotFound();
})->with([
    '/_onizleme/yon-c',
    '/_onizleme/yon-c/yonetim-kurulu',
    '/_onizleme/yon-a/baska',
    '/_onizleme/cerceve/500?yol=/_onizleme/yon-a',
    '/_onizleme/cerceve/375',
    '/_onizleme/cerceve/375?yol=https://example.com',
    '/_onizleme/cerceve/375?yol=//example.com',
    '/_onizleme/cerceve/375?yol=/_onizleme//example.com',
    '/_onizleme/cerceve/375?yol=/_onizleme/%5Cexample.com',
    '/_onizleme/cerceve/375?yol=/panel',
    '/_onizleme/cerceve/375?yol=/_onizleme/%252e%252e/panel',
    '/_onizleme/cerceve/375?yol=/_onizleme/%2e%2e/panel',
    '/_onizleme/cerceve/375?yol=/_onizleme/yon-a%0A',
    '/_onizleme/cerceve/375?yol=/_onizleme/yon-a?x=1',
    '/_onizleme/cerceve/375?yol[]=/_onizleme/yon-a',
]);

it('does not fall through to the redirect table in production', function (string $path) {
    Redirect::factory()->create(['from_path' => $path, 'to_path' => '/x']);
    app()->detectEnvironment(fn () => 'production');

    $this->get($path)->assertNotFound();
})->with(['/_onizleme/yon-a', '/_onizleme/yon-c', '/_onizleme/cerceve/500']);

it('does not fall through to the redirect table in local either', function () {
    Redirect::factory()->create(['from_path' => '/_onizleme/yon-c', 'to_path' => '/x']);

    $this->get('/_onizleme/yon-c')->assertNotFound();
});

it('renders the frame with the width and the target and a single noindex meta', function () {
    $this->get('/_onizleme/cerceve/768?yol=/_onizleme/yon-b')
        ->assertOk()
        ->assertSee('<iframe', false)
        ->assertSee('width="768"', false)
        ->assertSee('src="/_onizleme/yon-b"', false)
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
});

it('renders one h1 and the noindex meta on every preview page', function (string $path) {
    $html = $this->get($path)->assertOk()->assertSee('<html lang="tr">', false)
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->getContent();

    expect(substr_count($html, '<h1'))->toBe(1);
})->with([
    '/_onizleme/yon-a',
    '/_onizleme/yon-b',
    '/_onizleme/yon-a/yonetim-kurulu',
    '/_onizleme/yon-b/yonetim-kurulu',
]);

it('shows the header of draft pages in the preview', function (string $path) {
    $this->seed([BoardsSeeder::class, SiteStructureSeeder::class]);

    expect(Page::query()->where('status', 'published')->count())->toBe(0);

    $this->get($path)->assertOk()
        ->assertSee('Hakkımızda')->assertSee('Burs')->assertSee('İletişim')->assertSee('Üye Ol')
        ->assertSee('Faaliyetler')->assertSee('Mezunlar')->assertSee('Medya')->assertSee('Destek Ol');
})->with(['/_onizleme/yon-a', '/_onizleme/yon-b', '/_onizleme/yon-a/yonetim-kurulu']);

it('catches nothing outside the preview prefix', function () {
    $this->get('/')->assertOk();
    $this->get('/olmayan-yol')->assertNotFound();
    $this->get('/onizleme-degil/yon-a')->assertNotFound();
    $this->get('/_onizlemex/yon-a')->assertNotFound();

    Redirect::factory()->create(['from_path' => '/olmayan-yol', 'to_path' => '/yeni']);
    $this->get('/olmayan-yol')->assertRedirect('/yeni');
});
