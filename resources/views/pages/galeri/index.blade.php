{{--
    Gallery albums (skeleton).

    $galleries    LengthAwarePaginator<Gallery>   12 per page, newest first; each has items_count
    $breadcrumbs  list<array{label, url}>
--}}
<x-layouts::site title="Galeri" description="MÜMDER fotoğraf galerisi.">
    <x-page-header title="Galeri" lead="Etkinliklerimizden fotoğraflar." :breadcrumbs="$breadcrumbs" />

    <x-section tone="white">
        <x-container>
            @if ($galleries->isEmpty())
                <p class="text-ink-muted">Henüz albüm yok.</p>
            @else
                <x-grid cols="3">
                    @foreach ($galleries as $gallery)
                        <li>
                            <x-card
                                :href="$gallery->url()"
                                :title="$gallery->title"
                                :excerpt="$gallery->items_count.' fotoğraf'"
                                :image-src="$gallery->coverUrl()"
                                :image-alt="$gallery->title"
                            />
                        </li>
                    @endforeach
                </x-grid>

                <div class="mt-10">{{ $galleries->links() }}</div>
            @endif
        </x-container>
    </x-section>
</x-layouts::site>
