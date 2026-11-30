{{--
    One project (skeleton).

    $project      Project
    $breadcrumbs  list<array{label, url}>
--}}
<x-layouts::site :title="$project->seoTitle()" :description="$project->seoDescription()">
    <x-page-header :title="$project->name" :lead="$project->summary" :breadcrumbs="$breadcrumbs" />

    <x-section tone="white">
        <x-container>
            <article>
                <p class="font-semibold text-navy">{{ $project->progress->getLabel() }}</p>

                @if (filled($project->coverUrl()))
                    <x-image :src="$project->coverUrl('1440')" :srcset="$project->coverSrcset()" :alt="(string) $project->cover_alt" :redundant-with="$project->name" :eager="true" class="mt-6 w-full rounded-md" />
                @endif

                <x-rich-text :html="$project->body" class="mt-8" />
            </article>
        </x-container>
    </x-section>
</x-layouts::site>
