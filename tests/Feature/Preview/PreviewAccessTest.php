<?php

use App\Models\Redirect;

it('serves the previews in local and testing', function (string $env, string $path) {
    app()->detectEnvironment(fn () => $env);

    $this->get($path)->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
})->with(['local', 'testing'])->with([
    '/_onizleme/bilesenler',
    '/_onizleme/cerceve/375?yol=/_onizleme/bilesenler',
    '/_onizleme/cerceve/1920?yol=/_onizleme/bilesenler',
]);

it('is a 404 outside local and testing', function (string $env, string $path) {
    app()->detectEnvironment(fn () => $env);

    $this->get($path)->assertNotFound();
})->with(['production', 'staging'])->with([
    '/_onizleme/bilesenler',
    '/_onizleme/cerceve/375?yol=/_onizleme/bilesenler',
]);

it('rejects unknown pages, widths and frame targets', function (string $path) {
    $this->get($path)->assertNotFound();
})->with([
    '/_onizleme/bilesenler/baska',
    '/_onizleme/bilinmeyen',
    '/_onizleme/cerceve/500?yol=/_onizleme/bilesenler',
    '/_onizleme/cerceve/375',
    '/_onizleme/cerceve/375?yol=https://example.com',
    '/_onizleme/cerceve/375?yol=//example.com',
    '/_onizleme/cerceve/375?yol=/_onizleme//example.com',
    '/_onizleme/cerceve/375?yol=/_onizleme/%5Cexample.com',
    '/_onizleme/cerceve/375?yol=/panel',
    '/_onizleme/cerceve/375?yol=/_onizleme/%252e%252e/panel',
    '/_onizleme/cerceve/375?yol=/_onizleme/%2e%2e/panel',
    '/_onizleme/cerceve/375?yol=/_onizleme/bilesenler%0A',
    '/_onizleme/cerceve/375?yol=/_onizleme/bilesenler?x=1',
    '/_onizleme/cerceve/375?yol[]=/_onizleme/bilesenler',
]);

it('does not fall through to the redirect table in production', function (string $path) {
    Redirect::factory()->create(['from_path' => $path, 'to_path' => '/x']);
    app()->detectEnvironment(fn () => 'production');

    $this->get($path)->assertNotFound();
})->with(['/_onizleme/bilesenler', '/_onizleme/bilinmeyen', '/_onizleme/cerceve/500']);

it('does not fall through to the redirect table in local either', function () {
    Redirect::factory()->create(['from_path' => '/_onizleme/bilinmeyen', 'to_path' => '/x']);

    $this->get('/_onizleme/bilinmeyen')->assertNotFound();
});

it('no longer serves the two retired design directions', function (string $direction) {
    $this->get("/_onizleme/{$direction}")->assertNotFound();
    $this->get("/_onizleme/{$direction}/yonetim-kurulu")->assertNotFound();
})->with(['yon-a', 'yon-b']);

it('renders the frame with the width and the target and a single noindex meta', function () {
    $this->get('/_onizleme/cerceve/768?yol=/_onizleme/bilesenler')
        ->assertOk()
        ->assertSee('<iframe', false)
        ->assertSee('width="768"', false)
        ->assertSee('src="/_onizleme/bilesenler"', false)
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
});

it('renders one h1 and the noindex meta on the showcase', function () {
    $html = $this->get('/_onizleme/bilesenler')->assertOk()->assertSee('<html lang="tr">', false)
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->getContent();

    expect(substr_count($html, '<h1'))->toBe(1);
});

it('catches nothing outside the preview prefix', function () {
    $this->get('/')->assertOk();
    $this->get('/olmayan-yol')->assertNotFound();
    $this->get('/onizleme-degil/bilesenler')->assertNotFound();
    $this->get('/_onizlemex/bilesenler')->assertNotFound();

    Redirect::factory()->create(['from_path' => '/olmayan-yol', 'to_path' => '/yeni']);
    $this->get('/olmayan-yol')->assertRedirect('/yeni');
});
