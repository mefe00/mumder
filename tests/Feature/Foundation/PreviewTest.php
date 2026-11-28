<?php

use App\Models\User;
use Illuminate\Support\Facades\URL;
use Tests\Fixtures\Article;

it('renders a signed preview of a draft and rejects unsigned access', function () {
    $a = Article::create(['title' => 'Taslak haber', 'status' => 'draft']);
    $this->get($a->previewUrl())->assertOk()->assertSee('Taslak haber')->assertSee('Önizleme');
    $this->get(route('preview', ['type' => 'x', 'id' => $a->id]))->assertForbidden();
});

it('sanitizes the body in the preview', function () {
    $a = Article::create(['title' => 'x', 'body' => '<p>iyi</p><script>alert(1)</script>']);
    $this->get($a->previewUrl())->assertOk()->assertSee('<p>iyi</p>', false)->assertDontSee('<script>alert', false);
});

it('returns 404 for classes that are not previewable', function () {
    $type = rtrim(strtr(base64_encode(User::class), '+/', '-_'), '=');
    $url = URL::signedRoute('preview', ['type' => $type, 'id' => 1]);
    $this->get($url)->assertNotFound();
});

it('rejects a tampered type', function () {
    $a = Article::create(['title' => 'x']);
    $url = str_replace(
        rtrim(strtr(base64_encode(Article::class), '+/', '-_'), '='),
        rtrim(strtr(base64_encode(User::class), '+/', '-_'), '='),
        $a->previewUrl(),
    );
    $this->get($url)->assertForbidden();
});

it('is marked noindex', function () {
    $a = Article::create(['title' => 'x']);
    $this->get($a->previewUrl())->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

it('sends privacy and cache headers with the preview', function () {
    $a = Article::create(['title' => 'x']);
    $response = $this->get($a->previewUrl())->assertOk();

    $response->assertHeader('Referrer-Policy', 'no-referrer')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    expect($response->headers->get('Cache-Control'))->toContain('private')->toContain('no-store');
});

it('rejects an expired preview signature', function () {
    $a = Article::create(['title' => 'x']);
    $url = $a->previewUrl();

    $this->travel(31)->minutes();

    $this->get($url)->assertForbidden();
});
