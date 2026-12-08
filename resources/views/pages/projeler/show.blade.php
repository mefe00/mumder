{{--
    One project: a dark header band (status badge, big serif title, the summary as the lead), the framed whole cover and the body
    in a reading column, and a side card with the status and the dates plus a call to support.

    $project      Project
    $breadcrumbs  list<array{label, url}>
--}}
@php
    $published = $project->published_at?->timezone('Europe/Istanbul');
    $updated = $project->updated_at?->timezone('Europe/Istanbul');

    $rows = [['label' => 'Durum', 'value' => $project->progress->getLabel()]];

    if ($published !== null) {
        $rows[] = ['label' => 'Yayın tarihi', 'value' => $published->translatedFormat('j F Y'), 'datetime' => $published->toDateString()];
    }

    if ($updated !== null && ($published === null || ! $updated->isSameDay($published))) {
        $rows[] = ['label' => 'Son güncelleme', 'value' => $updated->translatedFormat('j F Y'), 'datetime' => $updated->toDateString()];
    }

    $tone = match ($project->progress) {
        \App\Enums\ProjectStatus::Running => 'gold',
        \App\Enums\ProjectStatus::Completed => 'glass',
        default => 'glass',
    };
@endphp
<x-layouts::site :title="$project->seoTitle()" :description="$project->seoDescription()" :image="$project->ogImageUrl()"
    :breadcrumbs="$breadcrumbs">
    <x-content.detail-header :title="$project->name" :lead="$project->summary" :breadcrumbs="$breadcrumbs">
        <x-slot:meta>
            <x-content.badge :tone="$tone"><span class="sr-only">Durum: </span>{{ $project->progress->getLabel() }}</x-content.badge>
        </x-slot:meta>
    </x-content.detail-header>

    <x-section tone="white" :sheet="true">
        <x-container>
            <div class="grid gap-x-12 gap-y-12 lg:grid-cols-12">
                <article class="min-w-0 lg:col-span-8">
                    <x-content.cover :src="$project->coverUrl('1440')" :srcset="$project->coverSrcset()" :alt="(string) $project->cover_alt" :title="$project->name" class="mb-10" />

                    <x-rich-text :html="$project->body" />
                </article>

                <div class="min-w-0 space-y-10 lg:col-span-4">
                    <x-content.facts title="Proje bilgileri" :rows="$rows" />

                    <x-content.facts title="Projelerimize destek olun" tone="navy">
                        <p class="text-base text-navy-line">Projelerimizin sürmesi mezunlarımızın ve dostlarımızın desteğiyle mümkün.</p>
                        <x-button variant="gold" href="/destek-ol">Destek Ol</x-button>
                    </x-content.facts>

                    <p>
                        <a href="{{ route('projeler.index', absolute: false) }}" class="group inline-flex min-h-11 items-center gap-2 font-semibold text-navy transition-colors duration-200 hover:text-gold-deep">
                            <x-icon name="arrow-left" class="size-5" />
                            <span class="link-grow">Tüm projeler</span>
                        </a>
                    </p>
                </div>
            </div>
        </x-container>
    </x-section>
</x-layouts::site>
