<?php

use App\Enums\ProjectStatus;
use App\Models\Project;

it('lists published projects in the panel order with 12 per page', function () {
    foreach (range(1, 13) as $i) {
        Project::factory()->published()->create(['name' => "Proje {$i}", 'sort_order' => $i]);
    }

    $first = $this->get('/faaliyetler/projeler')->assertOk()->viewData('projects');
    $second = $this->get('/faaliyetler/projeler?page=2')->assertOk()->viewData('projects');

    expect($first)->toHaveCount(12)
        ->and($first->first()->name)->toBe('Proje 1')
        ->and($second->pluck('name')->all())->toBe(['Proje 13']);
});

it('leaves out drafts, scheduled and deleted projects', function () {
    Project::factory()->published()->create(['name' => 'Yayında']);
    Project::factory()->create(['name' => 'Taslak']);
    Project::factory()->scheduled()->create(['name' => 'Zamanlanmış']);
    Project::factory()->published()->create(['name' => 'Silinmiş'])->delete();

    expect($this->get('/faaliyetler/projeler')->viewData('projects')->pluck('name')->all())->toBe(['Yayında']);
});

it('filters by progress and treats an invalid value as no filter', function () {
    Project::factory()->published()->create(['name' => 'Yürüyen', 'progress' => ProjectStatus::Running]);
    Project::factory()->published()->create(['name' => 'Biten', 'progress' => ProjectStatus::Completed]);

    $names = fn (string $query) => $this->get('/faaliyetler/projeler'.$query)->assertOk()->viewData('projects')->pluck('name')->sort()->values()->all();

    expect($names('?durum=tamamlandi'))->toBe(['Biten'])
        ->and($names('?durum=yuruyor'))->toBe(['Yürüyen'])
        ->and($names('?durum=askida'))->toBe([])
        ->and($names('?durum=xyz'))->toBe(['Biten', 'Yürüyen']);
});

it('shows a project with its tab title and a single h1', function () {
    $project = Project::factory()->published()->create(['name' => 'Kütüphane Projesi', 'progress' => ProjectStatus::OnHold]);

    $response = $this->get($project->url())->assertOk()
        ->assertSee('<title>Kütüphane Projesi | MÜMDER</title>', false)
        ->assertSee('Askıda');

    expect(substr_count($response->getContent(), '<h1'))->toBe(1)
        ->and($response->viewData('breadcrumbs')[2])->toBe(['label' => 'Kütüphane Projesi', 'url' => $project->url()]);
});

it('answers 404 for a draft, scheduled, deleted or unknown project', function () {
    $draft = Project::factory()->create();
    $scheduled = Project::factory()->scheduled()->create();
    $deleted = Project::factory()->published()->create();
    $deleted->delete();

    foreach ([$draft, $scheduled, $deleted] as $project) {
        $this->get('/faaliyetler/projeler/'.$project->slug)->assertNotFound();
    }

    $this->get('/faaliyetler/projeler/yok')->assertNotFound();
});

it('matches Project::url() with the named route', function () {
    $project = Project::factory()->published()->create(['name' => 'Bir Proje']);

    expect($project->url())->toBe('/faaliyetler/projeler/bir-proje')
        ->and(route('projeler.index', absolute: false))->toBe('/faaliyetler/projeler');
});
