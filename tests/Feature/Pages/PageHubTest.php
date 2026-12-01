<?php

use App\Enums\PageTemplate;
use App\Models\Page;

beforeEach(fn () => $this->withoutVite());

function hubPage(string $title, string $slug, ?Page $parent = null, array $extra = []): Page
{
    return Page::factory()->published()->create(['title' => $title, 'slug' => $slug, 'parent_id' => $parent?->id, 'template' => PageTemplate::Default] + $extra);
}

it('lists the pages under a top-level page that has no body of its own', function () {
    $about = hubPage('Hakkımızda', 'hakkimizda', null, ['body' => null]);
    hubPage('Tarihçemiz', 'tarihcemiz', $about);
    hubPage('Değerlerimiz', 'degerlerimiz', $about);

    $this->get('/hakkimizda')->assertOk()
        ->assertSee('Hakkımızda bölümü sayfaları')
        ->assertSee('href="/hakkimizda/tarihcemiz"', false)
        ->assertSee('href="/hakkimizda/degerlerimiz"', false)
        ->assertDontSee('yakında yayınlanacak')
        ->assertDontSee('Bölümdeki sayfalar');
});

it('keeps the body and the section menu when a top-level page has a body', function () {
    $about = hubPage('Hakkımızda', 'hakkimizda', null, ['body' => '<p>Derneğimiz 1999 yılında kuruldu.</p>']);
    hubPage('Tarihçemiz', 'tarihcemiz', $about);
    hubPage('Değerlerimiz', 'degerlerimiz', $about);

    $this->get('/hakkimizda')->assertOk()
        ->assertSee('Derneğimiz 1999 yılında kuruldu.')
        ->assertDontSee('bölümü sayfaları')
        ->assertSee('Bölümdeki sayfalar');
});

it('shows the empty state for a page with neither a body nor pages under it', function () {
    hubPage('Burs', 'burs', null, ['body' => '']);

    $this->get('/burs')->assertOk()
        ->assertSee('Bu sayfanın içeriği yakında yayınlanacak.')
        ->assertDontSee('bölümü sayfaları');
});

it('shows the empty state, not its siblings, for a child page without a body', function () {
    $about = hubPage('Hakkımızda', 'hakkimizda', null, ['body' => '<p>Metin.</p>']);
    hubPage('Tarihçemiz', 'tarihcemiz', $about, ['body' => '']);
    hubPage('Değerlerimiz', 'degerlerimiz', $about);

    $this->get('/hakkimizda/tarihcemiz')->assertOk()
        ->assertSee('Bu sayfanın içeriği yakında yayınlanacak.')
        ->assertDontSee('bölümü sayfaları');
});

it('shows the description of a sub page on its hub card and nothing for one without', function () {
    $about = hubPage('Hakkımızda', 'hakkimizda', null, ['body' => null]);
    hubPage('Tarihçemiz', 'tarihcemiz', $about, ['seo_description' => 'Derneğin kuruluşundan bugüne yolculuğu.', 'body' => '<p>Uzun bir gövde metni burada yer alır.</p>']);
    hubPage('Değerlerimiz', 'degerlerimiz', $about, ['seo_description' => null, 'body' => '<p>Gövdeden üretilmemeli metni.</p>']);
    hubPage('Etik', 'etik', $about, ['seo_description' => '{{PLACEHOLDER}}']);

    $this->get('/hakkimizda')->assertOk()
        ->assertSee('Derneğin kuruluşundan bugüne yolculuğu.')
        ->assertDontSee('Gövdeden üretilmemeli metni.')
        ->assertDontSee('{{PLACEHOLDER}}');
});
