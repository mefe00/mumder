<?php

use App\Enums\ProjectStatus;
use App\Enums\PublishStatus;
use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Filament\Widgets\DraftsWidget;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

function validProjectData(array $overrides = []): array
{
    return [
        'name' => 'Mezun Mentorluk Programı',
        'body' => '<p>Proje ayrıntıları.</p>',
        'progress' => 'yuruyor',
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
        ->fillForm(['name' => null, 'body' => null, 'progress' => null])
        ->call('create')
        ->assertHasFormErrors(['name' => 'required', 'body', 'progress' => 'required']);
});

it('rejects an unknown progress', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateProject::class)
        ->fillForm(validProjectData(['progress' => 'bilinmiyor']))
        ->call('create')
        ->assertHasFormErrors(['progress']);
});

it('creates a project with an automatic slug and sort order at the end', function () {
    $first = Project::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(CreateProject::class)
        ->fillForm(validProjectData(['slug' => null]))
        ->call('create')
        ->assertHasNoFormErrors();

    $project = Project::query()->where('name', 'Mezun Mentorluk Programı')->firstOrFail();

    expect($project->slug)->toBe('mezun-mentorluk-programi')
        ->and($project->progress)->toBe(ProjectStatus::Running)
        ->and($project->sort_order)->toBeGreaterThan($first->sort_order);
});

it('limits the summary to 300 characters', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateProject::class)
        ->fillForm(validProjectData(['summary' => str_repeat('a', 301)]))
        ->call('create')
        ->assertHasFormErrors(['summary' => 'max']);
});

it('labels the progress values in Turkish', function () {
    expect(ProjectStatus::Running->getLabel())->toBe('Yürüyor')
        ->and(ProjectStatus::Completed->getLabel())->toBe('Tamamlandı')
        ->and(ProjectStatus::OnHold->getLabel())->toBe('Askıda');

    Project::factory()->create(['progress' => ProjectStatus::OnHold]);

    Livewire::actingAs(userWithRole('editor'))->test(ListProjects::class)->assertSee('Askıda');
});

it('filters by progress and searches by name', function () {
    $running = Project::factory()->create(['name' => 'Mentorluk', 'progress' => ProjectStatus::Running]);
    $done = Project::factory()->create(['name' => 'Kitap Bağışı', 'progress' => ProjectStatus::Completed]);

    $component = Livewire::actingAs(userWithRole('editor'))->test(ListProjects::class);

    $component->filterTable('progress', 'tamamlandi')
        ->assertCanSeeTableRecords([$done])
        ->assertCanNotSeeTableRecords([$running]);

    $component->removeTableFilter('progress')->searchTable('Mentor')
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
        ->fillForm(['name' => 'Yeni ad', 'progress' => 'tamamlandi'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($project->fresh()->name)->toBe('Yeni ad')
        ->and($project->fresh()->progress)->toBe(ProjectStatus::Completed);
});

// --- Publishing (draft / scheduled / published) --------------------------------------------------

it('creates projects as drafts that the published scope excludes', function () {
    $project = Project::factory()->create();

    expect($project->fresh()->status)->toBe(PublishStatus::Draft)
        ->and($project->published_at)->toBeNull()
        ->and(Project::published()->count())->toBe(0);
});

it('stamps published_at when a project is saved as published without a date', function () {
    $project = Project::factory()->create(['status' => PublishStatus::Published]);

    expect($project->fresh()->published_at)->not->toBeNull()
        ->and(Project::published()->pluck('id')->all())->toBe([$project->id]);
});

it('treats a project with a future publish date as scheduled', function () {
    $project = Project::factory()->scheduled()->create();

    expect($project->isScheduled())->toBeTrue()
        ->and(Project::published()->count())->toBe(0);
});

it('casts progress to the ProjectStatus enum and keeps it apart from the publish status', function () {
    $project = Project::factory()->create(['progress' => 'askida']);

    expect($project->fresh()->progress)->toBe(ProjectStatus::OnHold)
        ->and($project->fresh()->status)->toBe(PublishStatus::Draft)
        ->and(Schema::hasColumns('projects', ['progress', 'status', 'published_at']))->toBeTrue();
});

it('shows the publish section and the labelled progress select on the form', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateProject::class)
        ->assertFormFieldExists('status')
        ->assertFormFieldExists('published_at')
        ->assertFormFieldExists('progress', fn ($field) => $field->getLabel() === 'Proje durumu')
        ->assertSee('Yayın');
});

it('creates a project as a draft and as published from the form', function () {
    $component = Livewire::actingAs(userWithRole('editor'))->test(CreateProject::class);

    $component->fillForm(validProjectData(['name' => 'Taslak Proje', 'status' => 'draft']))
        ->call('create')
        ->assertHasNoFormErrors();

    Livewire::actingAs(userWithRole('editor'))->test(CreateProject::class)
        ->fillForm(validProjectData(['name' => 'Yayın Projesi', 'status' => 'published']))
        ->call('create')
        ->assertHasNoFormErrors();

    $draft = Project::query()->where('name', 'Taslak Proje')->firstOrFail();
    $published = Project::query()->where('name', 'Yayın Projesi')->firstOrFail();

    expect($draft->status)->toBe(PublishStatus::Draft)
        ->and($draft->published_at)->toBeNull()
        ->and($published->status)->toBe(PublishStatus::Published)
        ->and($published->published_at)->not->toBeNull();
});

it('keeps users without the publish permission to drafts and hides the bulk publish actions', function () {
    $this->seed(RolesSeeder::class);
    $user = User::factory()->create();
    $user->givePermissionTo(['projects.view_any', 'projects.view', 'projects.create', 'projects.update']);

    Livewire::actingAs($user)->test(CreateProject::class)
        ->assertFormFieldDisabled('status');

    $project = Project::factory()->create();

    Livewire::actingAs($user)->test(ListProjects::class)
        ->selectTableRecords([$project->id])
        ->assertActionHidden(TestAction::make('publish')->table()->bulk())
        ->assertActionHidden(TestAction::make('unpublish')->table()->bulk());
});

it('lets bulk actions publish and revert projects', function () {
    $project = Project::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(ListProjects::class)
        ->selectTableRecords([$project->id])
        ->callAction(TestAction::make('publish')->table()->bulk());

    expect($project->fresh()->status)->toBe(PublishStatus::Published)
        ->and($project->fresh()->published_at)->not->toBeNull();

    Livewire::actingAs(userWithRole('editor'))->test(ListProjects::class)
        ->selectTableRecords([$project->id])
        ->callAction(TestAction::make('unpublish')->table()->bulk());

    expect($project->fresh()->status)->toBe(PublishStatus::Draft);
});

it('shows the publish state column and filters the table by publish state', function () {
    $draft = Project::factory()->create();
    $published = Project::factory()->published()->create();
    $scheduled = Project::factory()->scheduled()->create();

    $component = Livewire::actingAs(userWithRole('editor'))->test(ListProjects::class)
        ->assertTableColumnExists('status')
        ->assertSee(['Taslak', 'Yayında', 'Zamanlanmış']);

    $component->filterTable('status', 'published')
        ->assertCanSeeTableRecords([$published])
        ->assertCanNotSeeTableRecords([$draft, $scheduled]);

    $component->filterTable('status', 'draft')
        ->assertCanSeeTableRecords([$draft])
        ->assertCanNotSeeTableRecords([$published, $scheduled]);
});

it('lists draft projects in the drafts widget', function () {
    $this->actingAs(userWithRole('editor'));
    Project::factory()->create(['name' => 'Taslak Proje']);
    Project::factory()->published()->create(['name' => 'Yayindaki Proje']);

    Livewire::test(DraftsWidget::class)
        ->assertSee(['Taslak Proje', 'Proje', 'Taslak'])
        ->assertDontSee('Yayindaki Proje');
});

it('moves the old status into progress and publishes existing projects when migrating up', function () {
    $migration = require database_path('migrations/2026_12_06_090000_add_publishing_to_projects_table.php');

    try {
        $migration->down();

        expect(Schema::hasColumn('projects', 'published_at'))->toBeFalse()
            ->and(Schema::hasColumn('projects', 'progress'))->toBeFalse();

        DB::table('projects')->insert([
            'name' => 'Eski Proje',
            'slug' => 'eski-proje',
            'body' => '<p>Eski.</p>',
            'status' => 'tamamlandi',
            'created_at' => '2026-03-04 10:00:00',
            'updated_at' => '2026-03-04 10:00:00',
        ]);

        $migration->up();

        $row = DB::table('projects')->where('slug', 'eski-proje')->first();

        expect($row->progress)->toBe('tamamlandi')
            ->and($row->status)->toBe('published')
            ->and($row->published_at)->toBe('2026-03-04 10:00:00');

        $migration->down();

        expect(DB::table('projects')->where('slug', 'eski-proje')->value('status'))->toBe('tamamlandi')
            ->and(Schema::hasColumns('projects', ['progress', 'published_at']))->toBeFalse();
    } finally {
        // Leave the schema migrated even when an assertion above failed.
        if (! Schema::hasColumn('projects', 'published_at')) {
            $migration->up();
        }

        DB::table('projects')->where('slug', 'eski-proje')->delete();
    }
});
