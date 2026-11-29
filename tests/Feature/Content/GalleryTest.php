<?php

use App\Filament\Resources\Galleries\Pages\CreateGallery;
use App\Filament\Resources\Galleries\Pages\EditGallery;
use App\Filament\Resources\Galleries\Pages\ListGalleries;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\MediaLibrary\Conversions\Jobs\PerformConversionsJob;

function fakeImagePath(): string
{
    $path = sys_get_temp_dir().'/gallery-'.uniqid().'.png';
    imagepng(imagecreatetruecolor(1600, 900), $path);

    return $path;
}

it('lets the editor manage and the viewer only read galleries', function () {
    $gallery = Gallery::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(ListGalleries::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$gallery])
        ->assertActionVisible('create');

    $viewer = userWithRole('izleyici');
    Livewire::actingAs($viewer)->test(ListGalleries::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$gallery])
        ->assertActionHidden('create');

    $this->actingAs($viewer)->get('/panel/galleries/create')->assertForbidden();
    $this->actingAs($viewer)->get("/panel/galleries/{$gallery->id}/edit")->assertForbidden();
    $this->actingAs($viewer)->get("/panel/galleries/{$gallery->id}")->assertOk();
});

it('requires a gallery title', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateGallery::class)
        ->fillForm(['title' => null])
        ->call('create')
        ->assertHasFormErrors(['title' => 'required']);
});

it('refuses a gallery item without alt text at the database level', function () {
    $gallery = Gallery::factory()->create();

    expect(fn () => GalleryItem::query()->create(['gallery_id' => $gallery->id, 'caption' => 'Açıklama']))
        ->toThrow(QueryException::class);
});

it('refuses a gallery item without alt text in the form', function () {
    Storage::fake('public');
    Storage::fake('local');

    Livewire::actingAs(userWithRole('editor'))->test(CreateGallery::class)
        ->fillForm([
            'title' => 'Yıllık toplantı',
            'items' => [['image' => [UploadedFile::fake()->image('a.png')], 'alt' => '', 'caption' => 'Açıklama']],
        ])
        ->call('create')
        ->assertHasFormErrors(['items.0.alt' => 'required']);

    expect(Gallery::query()->count())->toBe(0);
});

it('creates a gallery with ordered items and their images', function () {
    Storage::fake('public');
    Storage::fake('local');

    Livewire::actingAs(userWithRole('editor'))->test(CreateGallery::class)
        ->fillForm([
            'title' => 'Yıllık toplantı',
            'items' => [
                ['image' => [UploadedFile::fake()->image('a.png')], 'alt' => 'Açılış konuşması', 'image_focal_x' => 50, 'image_focal_y' => 50, 'caption' => 'Başkan'],
                ['image' => [UploadedFile::fake()->image('b.png')], 'alt' => 'Katılımcılar', 'image_focal_x' => 50, 'image_focal_y' => 50, 'caption' => null],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $gallery = Gallery::query()->firstOrFail()->load('items');

    expect($gallery->slug)->toBe('yillik-toplanti')
        ->and($gallery->items)->toHaveCount(2)
        ->and($gallery->items->pluck('alt')->all())->toBe(['Açılış konuşması', 'Katılımcılar'])
        ->and($gallery->items->first()->getFirstMedia('image'))->not->toBeNull();
});

it('limits the alt text and caption lengths', function () {
    Storage::fake('public');
    Storage::fake('local');

    Livewire::actingAs(userWithRole('editor'))->test(CreateGallery::class)
        ->fillForm([
            'title' => 'Uzun',
            'items' => [['image' => [UploadedFile::fake()->image('a.png')], 'alt' => str_repeat('a', 161), 'caption' => str_repeat('b', 256)]],
        ])
        ->call('create')
        ->assertHasFormErrors(['items.0.alt' => 'max', 'items.0.caption' => 'max']);
});

it('shows the item count and the first item as the cover', function () {
    Storage::fake('public');
    Storage::fake('local');
    $gallery = Gallery::factory()->create();
    $first = GalleryItem::factory()->for($gallery)->create(['sort_order' => 1]);
    GalleryItem::factory()->for($gallery)->create(['sort_order' => 2]);
    GalleryItem::factory()->for($gallery)->create(['sort_order' => 3]);
    $path = fakeImagePath();
    $first->addMedia($path)->toMediaCollection('image');

    Livewire::actingAs(userWithRole('editor'))->test(ListGalleries::class)
        ->assertCanSeeTableRecords([$gallery])
        ->assertTableColumnStateSet('items_count', 3, $gallery)
        ->assertTableColumnStateSet('cover', $first->fresh()->imageUrl('480'), $gallery);

    expect($gallery->fresh()->coverUrl('480'))->toBe($first->fresh()->imageUrl('480'))->toEndWith('-480.webp');
    @unlink($path);
});

it('filters galleries by publish state', function () {
    $this->travelTo('2026-12-10 12:00');

    $draft = Gallery::factory()->create();
    $published = Gallery::factory()->published()->create();
    $scheduled = Gallery::factory()->scheduled()->create();

    $component = Livewire::actingAs(userWithRole('editor'))->test(ListGalleries::class);

    $component->filterTable('status', 'published')
        ->assertCanSeeTableRecords([$published])
        ->assertCanNotSeeTableRecords([$draft, $scheduled]);

    $component->filterTable('status', 'scheduled')
        ->assertCanSeeTableRecords([$scheduled])
        ->assertCanNotSeeTableRecords([$draft, $published]);
});

it('searches by title and deletes to the trash and restores', function () {
    $gallery = Gallery::factory()->create(['title' => 'Piknik fotoğrafları']);
    $other = Gallery::factory()->create(['title' => 'Bambaşka']);

    $component = Livewire::actingAs(userWithRole('editor'))->test(ListGalleries::class)
        ->searchTable('Piknik')
        ->assertCanSeeTableRecords([$gallery])
        ->assertCanNotSeeTableRecords([$other])
        ->searchTable(null);

    $component->callAction(TestAction::make('delete')->table($gallery));
    expect(Gallery::onlyTrashed()->count())->toBe(1);

    $component->filterTable('trashed', false)
        ->assertCanSeeTableRecords([$gallery])
        ->callAction(TestAction::make('restore')->table($gallery));

    expect(Gallery::query()->count())->toBe(2);
});

it('bulk publishes and unpublishes galleries with the publish permission', function () {
    $a = Gallery::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(ListGalleries::class)
        ->selectTableRecords([$a->id])
        ->callAction(TestAction::make('publish')->table()->bulk());

    expect($a->fresh()->isPublished())->toBeTrue();

    Livewire::actingAs(userWithRole('editor'))->test(ListGalleries::class)
        ->selectTableRecords([$a->id])
        ->callAction(TestAction::make('unpublish')->table()->bulk());

    expect($a->fresh()->publishState())->toBe('draft');

    $this->seed(RolesSeeder::class);
    $user = User::factory()->create();
    $user->givePermissionTo(['galleries.view_any', 'galleries.view', 'galleries.update']);

    Livewire::actingAs($user)->test(ListGalleries::class)
        ->selectTableRecords([$a->id])
        ->assertActionHidden(TestAction::make('publish')->table()->bulk());
});

it('edits an existing gallery with its items', function () {
    Storage::fake('public');
    Storage::fake('local');
    $gallery = Gallery::factory()->create(['title' => 'Eski']);
    $item = GalleryItem::factory()->for($gallery)->create(['alt' => 'Eski alt']);
    $path = fakeImagePath();
    $item->addMedia($path)->toMediaCollection('image');

    Livewire::actingAs(userWithRole('editor'))->test(EditGallery::class, ['record' => $gallery->id])
        ->assertFormSet(fn (array $state) => collect($state['items'])->first()['alt'] === 'Eski alt')
        ->fillForm(['title' => 'Yeni'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($gallery->fresh()->title)->toBe('Yeni');
    @unlink($path);
});

it('falls back to the original image while WebP conversions are queued', function () {
    Storage::fake('public');
    Storage::fake('local');
    Queue::fake();
    config(['media-library.queue_conversions_by_default' => true]);

    $item = GalleryItem::factory()->for(Gallery::factory())->create();
    $path = fakeImagePath();
    $media = $item->addMedia($path)->toMediaCollection('image');

    Queue::assertPushed(PerformConversionsJob::class);

    expect($media->fresh()->hasGeneratedConversion('960'))->toBeFalse()
        ->and($item->imageUrl('960'))->toBe($media->getUrl())
        ->and($item->imageUrl('960'))->not->toContain('conversions/');

    @unlink($path);
});

it('generates WebP conversions for gallery item images', function () {
    Storage::fake('public');
    Storage::fake('local');

    $item = GalleryItem::factory()->for(Gallery::factory())->create();
    $path = fakeImagePath();
    $item->addMedia($path)->toMediaCollection('image');

    expect($item->imageUrl('960'))->toEndWith('-960.webp')
        ->and($item->imageUrl('480'))->toEndWith('-480.webp');

    @unlink($path);
});

it('has no image url without media', function () {
    expect(GalleryItem::factory()->for(Gallery::factory())->create()->imageUrl())->toBeNull();
});

it('escapes the description in the preview body', function () {
    $gallery = Gallery::factory()->create(['description' => "Birinci satır\n<script>alert(1)</script>"]);

    expect($gallery->body)->not->toContain('<script')
        ->and($gallery->body)->toContain('Birinci satır');
});
