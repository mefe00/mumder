<?php

use App\Enums\PageTemplate;
use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(fn () => $this->withoutVite());

it('stores an editor’s inline upload and displays it inside the published news article', function () {
    Storage::fake('public');
    $upload = 'editor-upload';
    $document = [
        'type' => 'doc',
        'content' => [
            ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Haber metni.']]],
            ['type' => 'image', 'attrs' => ['id' => $upload, 'src' => '/pending.png', 'alt' => 'Etkinlik fotoğrafı']],
        ],
    ];

    Livewire::actingAs(userWithRole('editor'))->test(CreatePost::class)
        ->fillForm(['type' => 'haber', 'title' => 'Görselli haber'])
        ->set('componentFileAttachments.data.body.'.$upload, UploadedFile::fake()->image('fotograf.png'))
        ->set('data.body', $document)
        ->call('create')
        ->assertHasNoFormErrors();

    $files = Storage::disk('public')->files('content-images');
    expect($files)->toHaveCount(1);

    $post = Post::query()->firstOrFail();
    expect($post->body)->toContain('data-id="'.$files[0].'"', 'src="/storage/'.$files[0].'"');
    $post->update(['status' => 'published', 'published_at' => now()->subMinute()]);

    $this->get($post->url())->assertOk()->assertSee('src="/storage/'.$files[0].'"', false)->assertSee('Etkinlik fotoğrafı');
});

it('shows pages whose whole body is a photo and removes unsafe image sources and attributes', function () {
    $body = '<img src="/storage/content-images/example.png" alt="Toplantı" onerror="alert(1)">'
        .'<img src="https://example.test/pixel.png"><img src="/storage/content-images/../bildirim.png">';

    Page::factory()->published()->create(['template' => PageTemplate::Default, 'slug' => 'foto', 'body' => $body]);

    $this->get('/foto')->assertOk()
        ->assertSee('src="/storage/content-images/example.png"', false)
        ->assertSee('alt="Toplantı"', false)
        ->assertDontSee('onerror', false)
        ->assertDontSee('example.test', false)
        ->assertDontSee('bildirim.png', false);
});
