{{--
    One alumni story (skeleton).

    $story        AlumniStory
    $alumnus      Alumnus
    $person       ?Person   null when the person was deleted
    $breadcrumbs  list<array{label, url}>
--}}
<x-layouts::site :title="$story->seoTitle()" :description="$story->seoDescription()">
    <x-page-header :title="$story->title" :breadcrumbs="$breadcrumbs" />

    <x-section tone="white">
        <x-container>
            <article>
                @if ($person !== null)
                    <p class="font-semibold text-navy">
                        {{ $person->name }}
                        @if (filled($alumnus->current_position))
                            <span class="font-normal text-ink-muted">, {{ $alumnus->current_position }}</span>
                        @endif
                    </p>
                @endif

                @if (filled($story->coverUrl()))
                    <x-image :src="$story->coverUrl('1440')" :srcset="$story->coverSrcset()" :alt="(string) $story->cover_alt" :redundant-with="$story->title" :eager="true" class="mt-6 w-full rounded-md" />
                @endif

                <x-rich-text :html="$story->body" class="mt-8" />
            </article>
        </x-container>
    </x-section>
</x-layouts::site>
