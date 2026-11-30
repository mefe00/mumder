{{--
    News list (skeleton; the real design comes from the front end).

    $posts        LengthAwarePaginator<Post>   12 per page, newest first
    $type         ?PostType                    the active ?tur= filter
    $types        list<PostType>
    $breadcrumbs  list<array{label, url}>
--}}
<x-layouts::site title="Haberler" description="MÜMDER haberleri ve duyuruları.">
    <x-page-header title="Haberler" lead="Dernekten haberler ve duyurular." :breadcrumbs="$breadcrumbs" />

    <x-section tone="white">
        <x-container>
            <nav aria-label="Tür süzgeci" class="mb-8 flex flex-wrap gap-2">
                <x-button :variant="$type === null ? 'solid' : 'outline'" size="sm" :href="route('haberler.index', absolute: false)">Tümü</x-button>
                @foreach ($types as $option)
                    <x-button :variant="$type === $option ? 'solid' : 'outline'" size="sm" :href="route('haberler.index', ['tur' => $option->value], absolute: false)">{{ $option->getLabel() }}</x-button>
                @endforeach
            </nav>

            @if ($posts->isEmpty())
                <p class="text-ink-muted">Henüz haber yok.</p>
            @else
                <x-grid cols="3">
                    @foreach ($posts as $post)
                        <li>
                            <x-card
                                :href="$post->url()"
                                :title="$post->title"
                                :date="$post->published_at"
                                :excerpt="$post->excerptText()"
                                :image-src="$post->coverUrl()"
                                :image-srcset="$post->coverSrcset()"
                                :image-alt="(string) $post->cover_alt"
                            />
                        </li>
                    @endforeach
                </x-grid>

                <div class="mt-10">{{ $posts->links() }}</div>
            @endif
        </x-container>
    </x-section>
</x-layouts::site>
