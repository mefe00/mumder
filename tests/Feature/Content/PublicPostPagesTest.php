<?php

use App\Enums\PostType;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Models\Post;

function publicPostTestImage(object $model, string $collection): void
{
    $path = sys_get_temp_dir().'/post-'.uniqid().'.png';
    $image = imagecreatetruecolor(32, 24);
    imagepng($image, $path);
    imagedestroy($image);
    $model->addMedia($path)->toMediaCollection($collection);
}

it('lists published posts newest first with 12 per page', function () {
    foreach (range(1, 13) as $i) {
        Post::factory()->published()->create(['title' => "Haber {$i}", 'published_at' => now()->subDays(20 - $i)]);
    }

    $first = $this->get('/medya/haberler')->assertOk();
    $second = $this->get('/medya/haberler?page=2')->assertOk();

    expect($first->viewData('posts'))->toHaveCount(12)
        ->and($first->viewData('posts')->first()->title)->toBe('Haber 13')
        ->and($second->viewData('posts'))->toHaveCount(1)
        ->and($second->viewData('posts')->first()->title)->toBe('Haber 1');
});

it('leaves out drafts, scheduled posts, deleted posts and possible duplicates from the list', function () {
    $original = Post::factory()->published()->create(['title' => 'Asıl']);
    Post::factory()->published()->create(['title' => 'Mükerrer'])->forceFill(['possible_duplicate_of_id' => $original->id])->save();
    Post::factory()->create(['title' => 'Taslak']);
    Post::factory()->scheduled()->create(['title' => 'Zamanlanmış']);
    Post::factory()->published()->create(['title' => 'Silinmiş'])->delete();

    expect($this->get('/medya/haberler')->assertOk()->viewData('posts')->pluck('title')->all())->toBe(['Asıl']);
});

it('filters by type and treats an invalid type as no filter', function () {
    Post::factory()->published()->create(['title' => 'Bir haber', 'type' => PostType::Haber]);
    Post::factory()->published()->create(['title' => 'Bir duyuru', 'type' => PostType::Duyuru]);

    $titles = fn (string $query) => $this->get('/medya/haberler'.$query)->assertOk()->viewData('posts')->pluck('title')->sort()->values()->all();

    expect($titles('?tur=haber'))->toBe(['Bir haber'])
        ->and($titles('?tur=duyuru'))->toBe(['Bir duyuru'])
        ->and($titles('?tur=baska'))->toBe(['Bir duyuru', 'Bir haber'])
        ->and($titles('?tur[]=haber'))->toBe(['Bir duyuru', 'Bir haber']);
});

it('shows a post with its title tag, a single h1, the clean body and a breadcrumb', function () {
    $post = Post::factory()->published()->create([
        'title' => 'Yeni Haber',
        'body' => '<p>Güvenli metin</p><script>alert(1)</script>',
        'seo_description' => 'Arama açıklaması',
    ]);

    $response = $this->get($post->url())->assertOk()
        ->assertSee('<title>Yeni Haber | MÜMDER</title>', false)
        ->assertSee('<meta name="description" content="Arama açıklaması">', false)
        ->assertSee('Güvenli metin')
        ->assertDontSee('alert(1)', false);

    expect(substr_count($response->getContent(), '<h1'))->toBe(1)
        ->and($response->viewData('breadcrumbs'))->toBe([
            ['label' => 'Medya', 'url' => null],
            ['label' => 'Haberler', 'url' => '/medya/haberler'],
            ['label' => 'Yeni Haber', 'url' => $post->url()],
        ]);
});

it('answers 404 for a draft, scheduled, deleted or unknown post', function () {
    $draft = Post::factory()->create();
    $scheduled = Post::factory()->scheduled()->create();
    $deleted = Post::factory()->published()->create();
    $deleted->delete();

    foreach ([$draft, $scheduled, $deleted] as $post) {
        $this->get('/medya/haberler/'.$post->slug)->assertNotFound();
    }

    $this->get('/medya/haberler/yok-boyle-bir-haber')->assertNotFound();
});

it('gives the previous (older) and next (newer) post and three related latest posts', function () {
    $older = Post::factory()->published()->create(['title' => 'Eski', 'published_at' => now()->subDays(5)]);
    $middle = Post::factory()->published()->create(['title' => 'Orta', 'published_at' => now()->subDays(3)]);
    $newer = Post::factory()->published()->create(['title' => 'Yeni', 'published_at' => now()->subDays(1)]);
    Post::factory()->create(['title' => 'Taslak', 'published_at' => now()->subDays(2)]);
    Post::factory()->published()->create(['title' => 'Mükerrer', 'published_at' => now()->subDays(2)])
        ->forceFill(['possible_duplicate_of_id' => $older->id])->save();
    Post::factory()->published()->create(['title' => 'Ekstra', 'published_at' => now()->subDays(10)]);

    $response = $this->get($middle->url())->assertOk();

    expect($response->viewData('previous')->title)->toBe('Eski')
        ->and($response->viewData('next')->title)->toBe('Yeni')
        ->and($response->viewData('related')->pluck('title')->all())->toBe(['Yeni', 'Eski', 'Ekstra']);

    expect($this->get($older->url())->viewData('previous')->title)->toBe('Ekstra')
        ->and($this->get($newer->url())->viewData('next'))->toBeNull();
});

it('shows the photos of the linked published gallery only', function () {
    $gallery = Gallery::factory()->published()->create();
    $second = GalleryItem::factory()->create(['gallery_id' => $gallery->id, 'sort_order' => 2, 'alt' => 'İkinci']);
    $first = GalleryItem::factory()->create(['gallery_id' => $gallery->id, 'sort_order' => 1, 'alt' => 'Birinci']);
    publicPostTestImage($second, 'image');
    publicPostTestImage($first, 'image');
    GalleryItem::factory()->create(['gallery_id' => $gallery->id, 'sort_order' => 3]);

    $post = Post::factory()->published()->create(['gallery_id' => $gallery->id]);

    $photos = $this->get($post->url())->assertOk()->viewData('photos');

    expect(array_column($photos, 'alt'))->toBe(['Birinci', 'İkinci']);

    $draftGallery = Gallery::factory()->create();
    publicPostTestImage(GalleryItem::factory()->create(['gallery_id' => $draftGallery->id]), 'image');
    $other = Post::factory()->published()->create(['gallery_id' => $draftGallery->id]);

    expect($this->get($other->url())->assertOk()->viewData('photos'))->toBe([])
        ->and($this->get(Post::factory()->published()->create()->url())->viewData('photos'))->toBe([]);
});

it('shows the source button only for a valid http source link', function () {
    $with = Post::factory()->published()->create(['source_url' => 'https://example.org/haber']);
    $without = Post::factory()->published()->create(['source_url' => null]);
    $unsafe = Post::factory()->published()->create();
    $unsafe->forceFill(['source_url' => 'javascript:alert(1)'])->saveQuietly();
    $mail = Post::factory()->published()->create(['source_url' => 'mailto:a@example.org']);

    $this->get($with->url())->assertOk()->assertSee('Kaynağa Git')->assertSee('https://example.org/haber');
    $this->get($without->url())->assertOk()->assertDontSee('Kaynağa Git');
    $this->get($unsafe->url())->assertOk()->assertDontSee('Kaynağa Git')->assertDontSee('javascript:', false);
    $this->get($mail->url())->assertOk()->assertDontSee('Kaynağa Git');
});

it('builds Post::url() from the named route with the same address as before', function () {
    $post = Post::factory()->published()->create(['slug' => 'yeni-haber']);

    expect($post->url())->toBe('/medya/haberler/yeni-haber')
        ->and(route('haberler.show', ['slug' => 'yeni-haber'], absolute: false))->toBe($post->url())
        ->and(route('haberler.index', absolute: false))->toBe('/medya/haberler');
});
