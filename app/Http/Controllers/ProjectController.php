<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Models\Project;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public const PER_PAGE = 12;

    /**
     * Projects in the panel's order. `?durum=yuruyor|tamamlandi|askida` filters by progress; any other value means no filter.
     */
    public function index(Request $request): View
    {
        $durum = $request->query('durum');
        $progress = is_string($durum) ? ProjectStatus::tryFrom($durum) : null;

        $projects = Project::query()->published()
            ->when($progress !== null, fn (Builder $query) => $query->where('progress', $progress))
            ->with('media')
            ->ordered()
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('pages.projeler.index', [
            'projects' => $projects,
            'progress' => $progress,
            'statuses' => ProjectStatus::cases(),
            'breadcrumbs' => [['label' => 'Faaliyetler', 'url' => null], ['label' => 'Projeler', 'url' => route('projeler.index', absolute: false)]],
        ]);
    }

    public function show(string $slug): View
    {
        $project = Project::query()->published()->where('slug', $slug)->with('media')->firstOrFail();

        return view('pages.projeler.show', [
            'project' => $project,
            'breadcrumbs' => [
                ['label' => 'Faaliyetler', 'url' => null],
                ['label' => 'Projeler', 'url' => route('projeler.index', absolute: false)],
                ['label' => $project->name, 'url' => $project->url()],
            ],
        ]);
    }
}
