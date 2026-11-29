<?php

use App\Filament\Resources\AlumniStories\Pages\EditAlumniStory;
use App\Filament\Resources\AlumniStories\Pages\ListAlumniStories;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\Events\Pages\ListEvents;
use App\Filament\Resources\Galleries\Pages\EditGallery;
use App\Filament\Resources\Galleries\Pages\ListGalleries;
use App\Filament\Resources\PartnerInstitutions\Pages\EditPartnerInstitution;
use App\Filament\Resources\PartnerInstitutions\Pages\ListPartnerInstitutions;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Models\AlumniStory;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\PartnerInstitution;
use App\Models\Post;
use App\Models\Project;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

dataset('soft-deleted resources', [
    'posts' => [Post::class, ListPosts::class, EditPost::class],
    'events' => [Event::class, ListEvents::class, EditEvent::class],
    'galleries' => [Gallery::class, ListGalleries::class, EditGallery::class],
    'projects' => [Project::class, ListProjects::class, EditProject::class],
    'alumni stories' => [AlumniStory::class, ListAlumniStories::class, EditAlumniStory::class],
    'partner institutions' => [PartnerInstitution::class, ListPartnerInstitutions::class, EditPartnerInstitution::class],
]);

it('lets the editor permanently delete a trashed record from the list, the edit page and in bulk', function (string $model, string $list, string $edit) {
    $editor = userWithRole('editor');

    $fromList = $model::factory()->create();
    $fromList->delete();

    Livewire::actingAs($editor)->test($list)
        ->filterTable('trashed', 0)
        ->assertCanSeeTableRecords([$fromList])
        ->callAction(TestAction::make('forceDelete')->table($fromList));

    expect($model::withTrashed()->whereKey($fromList->getKey())->exists())->toBeFalse();

    $fromEdit = $model::factory()->create();
    $fromEdit->delete();

    Livewire::actingAs($editor)->test($edit, ['record' => $fromEdit->getKey()])
        ->callAction(ForceDeleteAction::class);

    expect($model::withTrashed()->whereKey($fromEdit->getKey())->exists())->toBeFalse();

    $a = $model::factory()->create();
    $b = $model::factory()->create();
    $a->delete();
    $b->delete();

    Livewire::actingAs($editor)->test($list)
        ->filterTable('trashed', 0)
        ->selectTableRecords([$a->getKey(), $b->getKey()])
        ->callAction(TestAction::make('forceDelete')->table()->bulk());

    expect($model::withTrashed()->count())->toBe(0);
})->with('soft-deleted resources');

it('hides permanent deletion from the viewer', function (string $model, string $list, string $edit) {
    $record = $model::factory()->create();
    $record->delete();

    $viewer = userWithRole('izleyici');

    Livewire::actingAs($viewer)->test($list)
        ->filterTable('trashed', 0)
        ->assertCanSeeTableRecords([$record])
        ->assertActionHidden(TestAction::make('forceDelete')->table($record));

    $this->actingAs($viewer)->get(route($edit::getRouteName(), ['record' => $record->getKey()]))->assertForbidden();

    expect($model::withTrashed()->whereKey($record->getKey())->exists())->toBeTrue();
})->with('soft-deleted resources');
