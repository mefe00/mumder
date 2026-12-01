{{--
    Gallery albums: cards with the cover (shown whole), the date and the photo count on the picture.

    $galleries    LengthAwarePaginator<Gallery>   12 per page, newest first; each has items_count
    $breadcrumbs  list<array{label, url}>
--}}
<x-layouts::site title="Galeri" description="MÜMDER fotoğraf galerisi.">
    <x-page-header title="Galeri" lead="Etkinliklerimizden fotoğraflar." :breadcrumbs="$breadcrumbs" />

    <x-section tone="white" :sheet="true" labelledby="album-listesi">
        <x-container>
            <h2 id="album-listesi" class="sr-only">Albümler</h2>

            @if ($galleries->isEmpty())
                <x-content.empty-state title="Henüz albüm yok" text="Etkinliklerden fotoğraflar yayımlandığında albümler burada listelenir.">
                    <x-button href="/medya/haberler">Haberler</x-button>
                    <x-button variant="outline" href="/faaliyetler/etkinlikler">Etkinlikler</x-button>
                </x-content.empty-state>
            @else
                <x-grid cols="3" class="gap-x-6 gap-y-6 lg:gap-x-8 lg:gap-y-8">
                    @foreach ($galleries as $gallery)
                        <li class="relative min-w-0">
                            <x-card
                                :href="$gallery->url()"
                                :title="$gallery->title"
                                :date="$gallery->published_at"
                                :image-src="$gallery->coverUrl()"
                                :image-alt="$gallery->title"
                                :poster="filled($gallery->coverUrl()) ? $gallery->coverIsPoster() : null"
                            />
                            <x-content.badge tone="white" class="pointer-events-none absolute top-4 left-4">{{ $gallery->items_count }} fotoğraf</x-content.badge>
                        </li>
                    @endforeach
                </x-grid>

                <div class="mt-12 md:mt-16">{{ $galleries->links() }}</div>
            @endif
        </x-container>
    </x-section>
</x-layouts::site>
