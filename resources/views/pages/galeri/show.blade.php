{{--
    One gallery album (skeleton).

    $gallery      Gallery
    $photos       list<array{url, srcset, alt, caption}>   in sort order
    $breadcrumbs  list<array{label, url}>
--}}
<x-layouts::site :title="$gallery->seoTitle()" :description="$gallery->seoDescription()">
    <x-page-header :title="$gallery->title" :lead="$gallery->description" :breadcrumbs="$breadcrumbs" />

    <x-section tone="white">
        <x-container>
            @if ($photos === [])
                <p class="text-ink-muted">Bu albümde henüz fotoğraf yok.</p>
            @else
                <x-grid cols="3">
                    @foreach ($photos as $photo)
                        <li>
                            <figure>
                                <x-image :src="$photo['url']" :srcset="$photo['srcset']" :alt="$photo['alt']" class="w-full rounded-md" />
                                @if ($photo['caption'] !== null)
                                    <figcaption class="mt-2 text-sm text-ink-muted">{{ $photo['caption'] }}</figcaption>
                                @endif
                            </figure>
                        </li>
                    @endforeach
                </x-grid>
            @endif
        </x-container>
    </x-section>
</x-layouts::site>
