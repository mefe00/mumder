{{--
    Projects list (skeleton).

    $projects     LengthAwarePaginator<Project>   12 per page, the panel's order
    $progress     ?ProjectStatus                  the active ?durum= filter
    $statuses     list<ProjectStatus>
    $breadcrumbs  list<array{label, url}>
--}}
<x-layouts::site title="Projeler" description="MÜMDER projeleri.">
    <x-page-header title="Projeler" lead="Derneğimizin yürüttüğü projeler." :breadcrumbs="$breadcrumbs" />

    <x-section tone="white">
        <x-container>
            <nav aria-label="Durum süzgeci" class="mb-8 flex flex-wrap gap-2">
                <x-button :variant="$progress === null ? 'solid' : 'outline'" size="sm" :href="route('projeler.index', absolute: false)">Tümü</x-button>
                @foreach ($statuses as $option)
                    <x-button :variant="$progress === $option ? 'solid' : 'outline'" size="sm" :href="route('projeler.index', ['durum' => $option->value], absolute: false)">{{ $option->getLabel() }}</x-button>
                @endforeach
            </nav>

            @if ($projects->isEmpty())
                <p class="text-ink-muted">Henüz proje yok.</p>
            @else
                <x-grid cols="3">
                    @foreach ($projects as $project)
                        <li>
                            <x-card
                                :href="$project->url()"
                                :title="$project->name"
                                :excerpt="$project->summary"
                                :image-src="$project->coverUrl()"
                                :image-srcset="$project->coverSrcset()"
                                :image-alt="(string) $project->cover_alt"
                            />
                        </li>
                    @endforeach
                </x-grid>

                <div class="mt-10">{{ $projects->links() }}</div>
            @endif
        </x-container>
    </x-section>
</x-layouts::site>
