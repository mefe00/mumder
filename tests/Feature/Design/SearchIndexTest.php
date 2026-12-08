<?php

use App\Models\Page;
use App\Models\Post;

it('lists public canonical URLs without unpublished, orphaned or duplicate content', function () {
    config(['app.url' => 'https://mumder.example']);

    $root = Page::factory()->published()->create(['slug' => 'bolum']);
    Page::factory()->published()->for($root, 'parent')->create(['slug' => 'gorunur']);
    $draft = Page::factory()->create(['slug' => 'taslak']);
    Page::factory()->published()->for($draft, 'parent')->create(['slug' => 'gizli-alt-sayfa']);
    $post = Post::factory()->published()->create(['slug' => 'haber']);
    Post::factory()->published()->create(['slug' => 'mukerrer', 'possible_duplicate_of_id' => $post->id]);

    $this->get('/sitemap.xml')->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('<loc>https://mumder.example/bolum/gorunur</loc>', escape: false)
        ->assertSee('<loc>https://mumder.example/medya/haberler/haber</loc>', escape: false)
        ->assertDontSee('taslak')
        ->assertDontSee('gizli-alt-sayfa')
        ->assertDontSee('mukerrer');
});

it('uses the configured origin and meaningful query parameters in public metadata', function () {
    config(['app.url' => 'https://mumder.example']);
    $this->get('/medya/haberler?tur=haber&page=2&utm_source=test')->assertOk()
        ->assertSee('rel="canonical" href="https://mumder.example/medya/haberler?tur=haber&amp;page=2"', escape: false)
        ->assertSee('property="og:title"', escape: false)
        ->assertSee('name="twitter:card"', escape: false);

    $post = Post::factory()->published()->create(['slug' => 'deneme']);
    $this->get($post->url())->assertOk()
        ->assertSee('application/ld+json', escape: false)
        ->assertSee('https://mumder.example/medya/haberler/deneme', escape: false);
});

it('advertises the sitemap only on production and serves security headers there', function () {
    config(['app.url' => 'https://mumder.example']);
    $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /')->assertDontSee('Sitemap:');

    app()->detectEnvironment(fn () => 'production');

    $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: https://mumder.example/sitemap.xml');
    $this->get('https://mumder.example/')->assertOk()
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($this->get('/')->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'none'");
});
