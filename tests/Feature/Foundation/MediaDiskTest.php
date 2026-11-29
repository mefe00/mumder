<?php

use App\Filament\Resources\AlumniStories\Pages\CreateAlumniStory;
use App\Models\AlumniStory;
use App\Models\Alumnus;
use App\Models\ScholarshipApplication;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\MediaLibrary\HasMedia;

/**
 * Every app/Models class implementing HasMedia, keyed by class name.
 *
 * @return array<class-string<HasMedia>, array{class-string<HasMedia>}>
 */
function hasMediaModels(): array
{
    $rows = [];

    foreach (glob(__DIR__.'/../../../app/Models/*.php') ?: [] as $file) {
        $class = 'App\\Models\\'.basename($file, '.php');

        if (is_subclass_of($class, HasMedia::class)) {
            $rows[$class] = [$class];
        }
    }

    return $rows;
}

it('declares the disk of every media collection explicitly', function (string $class) {
    $model = new $class;
    $model->registerMediaCollections();

    expect($model->mediaCollections)->not->toBeEmpty();

    foreach ($model->mediaCollections as $collection) {
        expect($collection->diskName)
            ->toBe($class === ScholarshipApplication::class ? 'local' : 'public', "{$class}::{$collection->name}");
    }
})->with(fn () => hasMediaModels());

it('discovers the HasMedia models', function () {
    expect(array_keys(hasMediaModels()))
        ->toContain('App\\Models\\Post', 'App\\Models\\Gallery', 'App\\Models\\Document', 'App\\Models\\ScholarshipApplication');
});

it('stores a cover uploaded through the panel form on the public disk', function () {
    Storage::fake('public');
    Storage::fake('local');
    Queue::fake();

    Livewire::actingAs(userWithRole('editor'))->test(CreateAlumniStory::class)
        ->fillForm([
            'alumni_id' => Alumnus::factory()->create()->id,
            'title' => 'Kapak diski',
            'body' => '<p>Metin.</p>',
            'cover' => [UploadedFile::fake()->image('kapak.png')],
            'cover_alt' => 'Mezun portre',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $media = AlumniStory::query()->firstOrFail()->getFirstMedia('cover');

    expect($media->disk)->toBe('public');
    Storage::disk('public')->assertExists($media->getPathRelativeToRoot());
    expect(Storage::disk('local')->allFiles())->not->toContain($media->getPathRelativeToRoot());
});
