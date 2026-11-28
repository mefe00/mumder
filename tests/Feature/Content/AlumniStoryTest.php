<?php

use App\Enums\PublishStatus;
use App\Filament\Resources\AlumniStories\Pages\CreateAlumniStory;
use App\Filament\Resources\AlumniStories\Pages\EditAlumniStory;
use App\Filament\Resources\AlumniStories\Pages\ListAlumniStories;
use App\Models\AlumniStory;
use App\Models\Alumnus;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function validStoryData(array $overrides = []): array
{
    return [
        'alumni_id' => Alumnus::factory()->create()->id,
        'title' => 'Üniversiteden iş dünyasına',
        'body' => '<p>Hikâye metni.</p>',
        ...$overrides,
    ];
}

it('lets the editor manage and the viewer only read alumni stories', function () {
    $story = AlumniStory::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(ListAlumniStories::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$story])
        ->assertActionVisible('create');

    $viewer = userWithRole('izleyici');
    Livewire::actingAs($viewer)->test(ListAlumniStories::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$story])
        ->assertActionHidden('create');

    $this->actingAs($viewer)->get('/panel/alumni-stories')->assertOk();
    $this->actingAs($viewer)->get('/panel/alumni-stories/create')->assertForbidden();
    $this->actingAs($viewer)->get("/panel/alumni-stories/{$story->id}/edit")->assertForbidden();
    $this->actingAs($viewer)->get("/panel/alumni-stories/{$story->id}")->assertOk();
});

it('validates the required story fields', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateAlumniStory::class)
        ->fillForm(['alumni_id' => null, 'title' => null, 'body' => null])
        ->call('create')
        ->assertHasFormErrors(['alumni_id' => 'required', 'title' => 'required', 'body']);
});

it('creates a draft story and fills the slug automatically', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateAlumniStory::class)
        ->fillForm(validStoryData(['slug' => null]))
        ->call('create')
        ->assertHasNoFormErrors();

    $story = AlumniStory::query()->firstOrFail();

    expect($story->slug)->toBe('universiteden-is-dunyasina')
        ->and($story->status)->toBe(PublishStatus::Draft);
});

it('limits the excerpt to 300 characters and keeps the slug unique', function () {
    $editor = userWithRole('editor');
    AlumniStory::factory()->create(['slug' => 'ayni-slug']);

    Livewire::actingAs($editor)->test(CreateAlumniStory::class)
        ->fillForm(validStoryData(['excerpt' => str_repeat('a', 301), 'slug' => 'ayni-slug']))
        ->call('create')
        ->assertHasFormErrors(['excerpt' => 'max', 'slug' => 'unique']);
});

it('never stores script tags from the rich text body', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateAlumniStory::class)
        ->fillForm(validStoryData(['body' => '<p>Merhaba</p><script>alert(1)</script><img src=x onerror=alert(1)>']))
        ->call('create')
        ->assertHasNoFormErrors();

    $body = AlumniStory::query()->firstOrFail()->body;

    expect($body)->toContain('Merhaba')
        ->and($body)->not->toContain('<script')
        ->and($body)->not->toContain('onerror');
});

it('requires alt text with a cover and stores the focal point', function () {
    Storage::fake('public');
    Storage::fake('local');
    Queue::fake();

    Livewire::actingAs(userWithRole('editor'))->test(CreateAlumniStory::class)
        ->fillForm(validStoryData(['cover' => [UploadedFile::fake()->image('kapak.png')], 'cover_alt' => null]))
        ->call('create')
        ->assertHasFormErrors(['cover_alt' => 'required']);

    Livewire::actingAs(userWithRole('editor'))->test(CreateAlumniStory::class)
        ->fillForm(validStoryData([
            'cover' => [UploadedFile::fake()->image('kapak.png')],
            'cover_alt' => 'Mezun portre',
            'cover_focal_x' => 30,
            'cover_focal_y' => 70,
        ]))
        ->call('create')
        ->assertHasNoFormErrors();

    $story = AlumniStory::query()->firstOrFail();

    expect($story->getFirstMedia('cover'))->not->toBeNull()
        ->and($story->cover_focal_x)->toBe(30)
        ->and($story->cover_focal_y)->toBe(70);
});

it('does not list a draft or scheduled story in published()', function () {
    $this->travelTo('2026-12-10 12:00');

    $published = AlumniStory::factory()->published()->create();
    $draft = AlumniStory::factory()->create();
    $scheduled = AlumniStory::factory()->scheduled()->create();

    expect(AlumniStory::published()->pluck('id')->all())->toBe([$published->id])
        ->not->toContain($draft->id, $scheduled->id);
});

it('filters by publish state and searches by title', function () {
    $this->travelTo('2026-12-10 12:00');

    $published = AlumniStory::factory()->published()->create(['title' => 'Mezuniyet sonrası']);
    $draft = AlumniStory::factory()->create(['title' => 'Bambaşka hikâye']);
    $scheduled = AlumniStory::factory()->scheduled()->create();

    $component = Livewire::actingAs(userWithRole('editor'))->test(ListAlumniStories::class);

    $component->filterTable('status', 'published')
        ->assertCanSeeTableRecords([$published])
        ->assertCanNotSeeTableRecords([$draft, $scheduled]);

    $component->filterTable('status', 'scheduled')
        ->assertCanSeeTableRecords([$scheduled])
        ->assertCanNotSeeTableRecords([$published, $draft]);

    $component->filterTable('status', 'draft')
        ->assertCanSeeTableRecords([$draft])
        ->assertCanNotSeeTableRecords([$published, $scheduled]);

    $component->removeTableFilter('status')->searchTable('Mezuniyet')
        ->assertCanSeeTableRecords([$published])
        ->assertCanNotSeeTableRecords([$draft]);
});

it('shows the alumnus name and can search stories by it', function () {
    $story = AlumniStory::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(ListAlumniStories::class)
        ->assertSee($story->alumnus->person->name)
        ->searchTable($story->alumnus->person->name)
        ->assertCanSeeTableRecords([$story]);
});

it('moves a story to the trash and restores', function () {
    $story = AlumniStory::factory()->create();
    $editor = userWithRole('editor');

    Livewire::actingAs($editor)->test(EditAlumniStory::class, ['record' => $story->getKey()])
        ->callAction(DeleteAction::class);

    expect($story->fresh()->trashed())->toBeTrue();

    Livewire::actingAs($editor)->test(ListAlumniStories::class)
        ->assertCanNotSeeTableRecords([$story])
        ->filterTable('trashed', 0)
        ->assertCanSeeTableRecords([$story])
        ->callAction(TestAction::make('restore')->table($story));

    expect($story->fresh()->trashed())->toBeFalse();
});

it('lets bulk actions publish and revert to draft', function () {
    $a = AlumniStory::factory()->create();
    $b = AlumniStory::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(ListAlumniStories::class)
        ->selectTableRecords([$a->id, $b->id])
        ->callAction(TestAction::make('publish')->table()->bulk());

    expect($a->fresh()->status)->toBe(PublishStatus::Published)
        ->and($b->fresh()->published_at)->not->toBeNull();

    Livewire::actingAs(userWithRole('editor'))->test(ListAlumniStories::class)
        ->selectTableRecords([$a->id, $b->id])
        ->callAction(TestAction::make('unpublish')->table()->bulk());

    expect($a->fresh()->status)->toBe(PublishStatus::Draft);
});

it('hides the bulk publish actions without the publish permission', function () {
    $this->seed(RolesSeeder::class);
    $user = User::factory()->create();
    $user->givePermissionTo(['alumni_stories.view_any', 'alumni_stories.view', 'alumni_stories.update', 'alumni_stories.delete']);
    $story = AlumniStory::factory()->create();

    Livewire::actingAs($user)->test(ListAlumniStories::class)
        ->selectTableRecords([$story->id])
        ->assertActionHidden(TestAction::make('publish')->table()->bulk())
        ->assertActionHidden(TestAction::make('unpublish')->table()->bulk());
});

it('offers the preview action and signs the url', function () {
    $story = AlumniStory::factory()->create();

    expect($story->previewUrl())->toContain('signature=');

    $this->actingAs(userWithRole('editor'))->get($story->previewUrl())->assertOk()->assertSee($story->title);
});

it('selects an alumnus by searching the person name', function () {
    $alumnus = Alumnus::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(CreateAlumniStory::class)
        ->fillForm(validStoryData(['alumni_id' => $alumnus->id]))
        ->call('create')
        ->assertHasNoFormErrors();

    expect(AlumniStory::query()->firstOrFail()->alumnus->is($alumnus))->toBeTrue();
});

it('edits an existing story', function () {
    $story = AlumniStory::factory()->create(['title' => 'Eski başlık']);

    Livewire::actingAs(userWithRole('editor'))->test(EditAlumniStory::class, ['record' => $story->id])
        ->fillForm(['title' => 'Yeni başlık'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($story->fresh()->title)->toBe('Yeni başlık');
});
