{{--
    Alumni stories list (skeleton).

    $stories      LengthAwarePaginator<AlumniStory>   12 per page, newest first (alumnus.person loaded)
    $breadcrumbs  list<array{label, url}>
--}}
<x-layouts::site title="Mezun Hikâyeleri" description="MÜMDER mezunlarının hikâyeleri.">
    <x-page-header title="Mezun Hikâyeleri" :breadcrumbs="$breadcrumbs" />

    <x-section tone="white">
        <x-container>
            @if ($stories->isEmpty())
                <p class="text-ink-muted">Henüz hikâye yok.</p>
            @else
                <x-grid cols="3">
                    @foreach ($stories as $story)
                        <li>
                            <x-card
                                :href="$story->url()"
                                :title="$story->title"
                                :date="$story->published_at"
                                :excerpt="$story->excerpt"
                                :image-src="$story->coverUrl()"
                                :image-srcset="$story->coverSrcset()"
                                :image-alt="(string) $story->cover_alt"
                            />
                        </li>
                    @endforeach
                </x-grid>

                <div class="mt-10">{{ $stories->links() }}</div>
            @endif
        </x-container>
    </x-section>
</x-layouts::site>
