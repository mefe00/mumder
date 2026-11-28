<?php

use App\Enums\ProjectStatus;
use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Models\Concerns\Publishable;
use App\Models\Project;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

function validProjectData(array $overrides = []): array
{
    return [
        'name' => 'Mezun Mentorluk Programı',
        'body' => '<p>Proje ayrıntıları.</p>',
        'status' => 'yuruyor',
        ...$overrides,
    ];
}

it('lets the editor manage and the viewer only read projects', function () {
    $project = Project::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(ListProjects::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$project])
        ->assertActionVisible('create');

    $viewer = userWithRole('izleyici');
    Livewire::actingAs($viewer)->test(ListProjects::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$project])
        ->assertActionHidden('create');

    $this->actingAs($viewer)->get('/panel/projects/create')->assertForbidden();
    $this->actingAs($viewer)->get("/panel/projects/{$project->id}/edit")->assertForbidden();
    $this->actingAs($viewer)->get("/panel/projects/{$project->id}")->assertOk();
});

it('validates the required project fields', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateProject::class)
        ->fillForm(['name' => null, 'body' => null, 'status' => null])
        ->call('create')
        ->assertHasFormErrors(['name' => 'required', 'body', 'status' => 'required']);
});

it('rejects an unknown status', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateProject::class)
        ->fillForm(validProjectData(['status' => 'bilinmiyor']))
        ->call('create')
        ->assertHasFormErrors(['status']);
});

it('creates a project with an automatic slug and sort order at the end', function () {
    $first = Project::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(CreateProject::class)
        ->fillForm(validProjectData(['slug' => null]))
        ->call('create')
        ->assertHasNoFormErrors();

    $project = Project::query()->where('name', 'Mezun Mentorluk Programı')->firstOrFail();

    expect($project->slug)->toBe('mezun-mentorluk-programi')
        ->and($project->status)->toBe(ProjectStatus::Running)
        ->and($project->sort_order)->toBeGreaterThan($first->sort_order);
});

it('is not a publishable content type', function () {
    expect(Schema::hasColumns('projects', ['published_at']))->toBeFalse()
        ->and(Schema::hasColumn('projects', 'status'))->toBeTrue()
        ->and(class_uses_recursive(Project::class))->not->toContain(Publishable::class);
});

it('limits the summary to 300 characters', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateProject::class)
        ->fillForm(validProjectData(['summary' => str_repeat('a', 301)]))
        ->call('create')
        ->assertHasFormErrors(['summary' => 'max']);
});

it('labels the statuses in Turkish', function () {
    expect(ProjectStatus::Running->getLabel())->toBe('Yürüyor')
        ->and(ProjectStatus::Completed->getLabel())->toBe('Tamamlandı')
        ->and(ProjectStatus::OnHold->getLabel())->toBe('Askıda');

    Project::factory()->create(['status' => ProjectStatus::OnHold]);

    Livewire::actingAs(userWithRole('editor'))->test(ListProjects::class)->assertSee('Askıda');
});

it('filters by status and searches by name', function () {
    $running = Project::factory()->create(['name' => 'Mentorluk', 'status' => ProjectStatus::Running]);
    $done = Project::factory()->create(['name' => 'Kitap Bağışı', 'status' => ProjectStatus::Completed]);

    $component = Livewire::actingAs(userWithRole('editor'))->test(ListProjects::class);

    $component->filterTable('status', 'tamamlandi')
        ->assertCanSeeTableRecords([$done])
        ->assertCanNotSeeTableRecords([$running]);

    $component->removeTableFilter('status')->searchTable('Mentor')
        ->assertCanSeeTableRecords([$running])
        ->assertCanNotSeeTableRecords([$done]);
});

it('reorders projects by sort order', function () {
    $first = Project::factory()->create();
    $second = Project::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(ListProjects::class)
        ->call('reorderTable', [$second->id, $first->id]);

    expect($second->fresh()->sort_order)->toBeLessThan($first->fresh()->sort_order)
        ->and(Project::ordered()->pluck('id')->all())->toBe([$second->id, $first->id]);
});

it('never stores script tags from the rich text body', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateProject::class)
        ->fillForm(validProjectData(['body' => '<p>Merhaba</p><script>alert(1)</script><img src=x onerror=alert(1)>']))
        ->call('create')
        ->assertHasNoFormErrors();

    $body = Project::query()->firstOrFail()->body;

    expect($body)->toContain('Merhaba')
        ->and($body)->not->toContain('<script')
        ->and($body)->not->toContain('onerror');
});

it('deletes to the trash and restores', function () {
    $project = Project::factory()->create();
    $component = Livewire::actingAs(userWithRole('editor'))->test(ListProjects::class);

    $component->callAction(TestAction::make('delete')->table($project));
    expect(Project::query()->count())->toBe(0)->and(Project::onlyTrashed()->count())->toBe(1);

    $component->assertCanNotSeeTableRecords([$project])
        ->filterTable('trashed', false)
        ->assertCanSeeTableRecords([$project])
        ->callAction(TestAction::make('restore')->table($project));

    expect(Project::query()->count())->toBe(1);
});

it('edits an existing project', function () {
    $project = Project::factory()->create(['name' => 'Eski ad']);

    Livewire::actingAs(userWithRole('editor'))->test(EditProject::class, ['record' => $project->id])
        ->fillForm(['name' => 'Yeni ad', 'status' => 'tamamlandi'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($project->fresh()->name)->toBe('Yeni ad')
        ->and($project->fresh()->status)->toBe(ProjectStatus::Completed);
});
