{{--
    One gallery album: the photo mosaic (bento) with a keyboard-friendly viewer (resources/js/components/lightbox.js).

    $gallery      Gallery
    $photos       list<array{url, srcset, alt, caption}>   in sort order
    $breadcrumbs  list<array{label, url}>
--}}
<x-layouts::site :title="$gallery->seoTitle()" :description="$gallery->seoDescription()" :image="$gallery->ogImageUrl()"
    :breadcrumbs="$breadcrumbs">
    <x-page-header :title="$gallery->title" :lead="$gallery->description" :breadcrumbs="$breadcrumbs" />

    <x-section tone="white" :sheet="true" labelledby="fotograflar-baslik">
        <x-container>
            <h2 id="fotograflar-baslik" class="sr-only">Fotoğraflar</h2>

            @if ($photos === [])
                <x-content.empty-state title="Bu albümde henüz fotoğraf yok" text="Fotoğraflar eklendiğinde burada görünecek.">
                    <x-button href="{{ route('galeri.index', absolute: false) }}">Tüm albümler</x-button>
                </x-content.empty-state>
            @else
                <p class="mb-8 text-lg text-ink-muted md:mb-10">{{ count($photos) }} fotoğraf. Büyütmek için bir fotoğrafa tıklayın; oklar ve Esc tuşlarıyla gezebilirsiniz.</p>

                <x-content.photo-grid :photos="$photos" :title="$gallery->title" />

                <p class="mt-12">
                    <a href="{{ route('galeri.index', absolute: false) }}" class="group inline-flex min-h-11 items-center gap-2 font-semibold text-navy transition-colors duration-200 hover:text-gold-deep">
                        <x-icon name="arrow-left" class="size-5" />
                        <span class="link-grow">Tüm albümler</span>
                    </a>
                </p>
            @endif
        </x-container>
    </x-section>
</x-layouts::site>
