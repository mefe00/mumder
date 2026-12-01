{{--
    Projects list: the status pills, then project cards (cover shown whole, status badge on the picture, summary).

    $projects     LengthAwarePaginator<Project>   12 per page, the panel's order
    $progress     ?ProjectStatus                  the active ?durum= filter
    $statuses     list<ProjectStatus>
    $breadcrumbs  list<array{label, url}>
--}}
@php
    $options = [['label' => 'Tümü', 'href' => route('projeler.index', absolute: false), 'active' => $progress === null]];

    foreach ($statuses as $option) {
        $options[] = ['label' => $option->getLabel(), 'href' => route('projeler.index', ['durum' => $option->value], absolute: false), 'active' => $progress === $option];
    }

    $tone = fn ($status): string => match ($status) {
        \App\Enums\ProjectStatus::Running => 'gold',
        \App\Enums\ProjectStatus::Completed => 'navy',
        default => 'white',
    };
@endphp
<x-layouts::site title="Projeler" description="MÜMDER projeleri.">
    <x-page-header title="Projeler" lead="Derneğimizin yürüttüğü projeler." :breadcrumbs="$breadcrumbs" />

    <x-section tone="white" :sheet="true" labelledby="proje-listesi">
        <x-container>
            <h2 id="proje-listesi" class="sr-only">Proje listesi</h2>

            <x-content.filter-pills label="Durum süzgeci" :options="$options" class="mb-8 md:mb-10" />

            @if ($projects->isEmpty())
                <x-content.empty-state
                    :title="$progress === null ? 'Henüz proje yok' : 'Bu durumda proje yok'"
                    :text="$progress === null ? 'Derneğin yürüttüğü projeler yayımlandığında burada listelenir.' : 'Seçtiğiniz durumda yayımlanmış proje bulunmuyor. Tüm projelere göz atabilirsiniz.'"
                >
                    @if ($progress !== null)
                        <x-button :href="route('projeler.index', absolute: false)">Tüm projeleri gör</x-button>
                    @endif
                    <x-button variant="outline" href="/faaliyetler/etkinlikler">Etkinlikler</x-button>
                </x-content.empty-state>
            @else
                <x-grid cols="3" class="gap-x-6 gap-y-6 lg:gap-x-8 lg:gap-y-8">
                    @foreach ($projects as $project)
                        <li class="relative min-w-0">
                            <x-card
                                :href="$project->url()"
                                :title="$project->name"
                                :excerpt="$project->summary"
                                :image-src="$project->coverUrl()"
                                :image-srcset="$project->coverSrcset()"
                                :image-alt="(string) $project->cover_alt"
                                :poster="filled($project->coverUrl()) ? $project->coverIsPoster() : null"
                                :class="filled($project->coverUrl()) ? '' : 'pt-16! md:pt-20!'"
                            />
                            <x-content.badge :tone="$tone($project->progress)" class="pointer-events-none absolute top-4 left-4">
                                <span class="sr-only">Durum: </span>{{ $project->progress->getLabel() }}
                            </x-content.badge>
                        </li>
                    @endforeach
                </x-grid>

                <div class="mt-12 md:mt-16">{{ $projects->links() }}</div>
            @endif
        </x-container>
    </x-section>
</x-layouts::site>
