<?php

use App\Enums\PageTemplate;
use App\Enums\PublishStatus;
use App\Models\Page;
use App\Models\Redirect;

beforeEach(fn () => $this->withoutVite());

function livePage(string $title, string $slug, ?Page $parent = null, array $extra = []): Page
{
    return Page::factory()->published()->create(['title' => $title, 'slug' => $slug, 'parent_id' => $parent?->id] + $extra);
}

it('shows a published root page and a published child page with the view of their template', function () {
    $about = livePage('Hakkımızda', 'hakkimizda');
    livePage('Tarihçemiz', 'tarihcemiz', $about, ['template' => PageTemplate::Faq]);

    $this->get('/hakkimizda')->assertOk()->assertViewIs('pages.page.default')->assertSee('Hakkımızda');
    $this->get('/hakkimizda/tarihcemiz')->assertOk()->assertViewIs('pages.page.faq')
        ->assertViewHas('page', fn (Page $page) => $page->slug === 'tarihcemiz');
});

it('treats a trailing slash as the same page', function () {
    $about = livePage('Hakkımızda', 'hakkimizda');
    livePage('Tarihçemiz', 'tarihcemiz', $about);

    $this->get('/hakkimizda/tarihcemiz/')->assertOk()->assertViewHas('page', fn (Page $page) => $page->slug === 'tarihcemiz');
});

it('answers 404 for a draft, a scheduled and a trashed page', function () {
    Page::factory()->create(['title' => 'Taslak', 'slug' => 'taslak']);
    Page::factory()->create(['title' => 'Zamanlanmış', 'slug' => 'zamanlanmis', 'status' => PublishStatus::Published, 'published_at' => now()->addDay()]);
    livePage('Silinmiş', 'silinmis')->delete();

    $this->get('/taslak')->assertNotFound();
    $this->get('/zamanlanmis')->assertNotFound();
    $this->get('/silinmis')->assertNotFound();
});

it('answers 404 for a page below a draft or trashed ancestor', function () {
    $draft = Page::factory()->create(['title' => 'Taslak', 'slug' => 'taslak']);
    livePage('Alt', 'alt', $draft);
    $trashed = livePage('Silinmiş', 'silinmis');
    livePage('Alt 2', 'alt-2', $trashed);
    $trashed->delete();

    $this->get('/taslak/alt')->assertNotFound();
    $this->get('/silinmis/alt-2')->assertNotFound();
});

it('answers 404 for a child under the wrong ancestor, a child without its parent and a wrong-case slug', function () {
    $about = livePage('Hakkımızda', 'hakkimizda');
    livePage('Tarihçemiz', 'tarihcemiz', $about);
    livePage('Burs', 'burs');

    $this->get('/burs/tarihcemiz')->assertNotFound();
    $this->get('/tarihcemiz')->assertNotFound();
    $this->get('/Hakkimizda')->assertNotFound();
    $this->get('/hakkimizda/tarihcemiz/fazla')->assertNotFound();
});

it('keeps the redirect table working and lets a page win over a redirect of the same path', function () {
    Redirect::query()->create(['from_path' => '/eski-yol', 'to_path' => '/yeni-yol', 'status_code' => 301]);
    Redirect::query()->create(['from_path' => '/hakkimizda', 'to_path' => '/baska', 'status_code' => 301]);
    livePage('Hakkımızda', 'hakkimizda');

    $this->get('/eski-yol')->assertRedirect('/yeni-yol')->assertStatus(301);
    $this->get('/hakkimizda')->assertOk();
    $this->get('/yok-boyle-bir-sayfa')->assertNotFound();
});

it('only answers GET and HEAD', function () {
    livePage('Hakkımızda', 'hakkimizda');

    $this->head('/hakkimizda')->assertOk();
    $this->post('/hakkimizda')->assertStatus(405);
});

it('prints the tab title as "Page Name | MÜMDER" with one h1', function () {
    livePage('Hakkımızda', 'hakkimizda');

    $response = $this->get('/hakkimizda')->assertOk()->assertSee('<title>Hakkımızda | MÜMDER</title>', false);

    expect(substr_count($response->getContent(), '<h1'))->toBe(1);
});

it('uses the seo title and description of the page', function () {
    livePage('Hakkımızda', 'hakkimizda', null, ['seo_title' => 'Biz Kimiz', 'seo_description' => 'Dernek hakkında kısa bilgi.']);

    $this->get('/hakkimizda')->assertOk()
        ->assertSee('<title>Biz Kimiz | MÜMDER</title>', false)
        ->assertSee('<meta name="description" content="Dernek hakkında kısa bilgi.">', false);
});

it('cleans the body before it reaches the view', function () {
    livePage('Hakkımızda', 'hakkimizda', null, ['body' => '<h1>Büyük</h1><p>Metin</p>']);
    Page::query()->where('slug', 'hakkimizda')->toBase()->update(['body' => '<p>Metin</p><script>alert(1)</script>']);

    $this->get('/hakkimizda')->assertOk()
        ->assertViewHas('body', fn (string $body) => ! str_contains($body, 'script') && str_contains($body, 'Metin'));
});

it('builds breadcrumbs from Ana Sayfa through the ancestors to the page', function () {
    $about = livePage('Hakkımızda', 'hakkimizda');
    $board = livePage('Kurullar', 'kurullar', $about);
    livePage('Yönetim', 'yonetim', $board);

    $this->get('/hakkimizda/kurullar/yonetim')->assertOk()->assertViewHas('breadcrumbs', [
        ['label' => 'Ana Sayfa', 'url' => '/'],
        ['label' => 'Hakkımızda', 'url' => '/hakkimizda'],
        ['label' => 'Kurullar', 'url' => '/hakkimizda/kurullar'],
        ['label' => 'Yönetim', 'url' => '/hakkimizda/kurullar/yonetim'],
    ]);
});

it('lists the published children of the root in order as section navigation, the current one active', function () {
    $about = livePage('Hakkımızda', 'hakkimizda');
    livePage('İkinci', 'ikinci', $about, ['sort_order' => 2]);
    livePage('Birinci', 'birinci', $about, ['sort_order' => 1]);
    Page::factory()->create(['title' => 'Taslak kardeş', 'slug' => 'taslak-kardes', 'parent_id' => $about->id, 'sort_order' => 3]);
    livePage('Silinmiş kardeş', 'silinmis-kardes', $about, ['sort_order' => 4])->delete();

    $expected = [
        ['label' => 'Birinci', 'url' => '/hakkimizda/birinci', 'description' => null, 'active' => false],
        ['label' => 'İkinci', 'url' => '/hakkimizda/ikinci', 'description' => null, 'active' => true],
    ];

    $this->get('/hakkimizda/ikinci')->assertOk()->assertViewHas('sectionNav', $expected);
    $this->get('/hakkimizda')->assertOk()->assertViewHas('sectionNav', [
        ['label' => 'Birinci', 'url' => '/hakkimizda/birinci', 'description' => null, 'active' => false],
        ['label' => 'İkinci', 'url' => '/hakkimizda/ikinci', 'description' => null, 'active' => false],
    ]);
});

it('marks the section child active on a deeper page and leaves the nav empty for a lone root page', function () {
    $about = livePage('Hakkımızda', 'hakkimizda');
    $board = livePage('Kurullar', 'kurullar', $about);
    livePage('Yönetim', 'yonetim', $board);
    livePage('İletişim', 'iletisim');

    $this->get('/hakkimizda/kurullar/yonetim')->assertViewHas('sectionNav', [
        ['label' => 'Kurullar', 'url' => '/hakkimizda/kurullar', 'description' => null, 'active' => true],
    ]);
    $this->get('/iletisim')->assertViewHas('sectionNav', []);
});
