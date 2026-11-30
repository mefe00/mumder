{{--
    One news item (skeleton).

    $post         Post
    $photos       list<array{url, srcset, alt, caption}>   photos of the linked published gallery
    $previous     ?Post   the listed post published just before
    $next         ?Post   the listed post published just after
    $related      Collection<int, Post>   the 3 latest other posts
    $sourceUrl    ?string   http(s) source link ("Kaynağa Git")
    $breadcrumbs  list<array{label, url}>
--}}
<x-layouts::site :title="$post->seoTitle()" :description="$post->seoDescription()">
    <x-page-header :title="$post->title" :breadcrumbs="$breadcrumbs" />

    <x-section tone="white">
        <x-container>
            <article>
                <p class="text-sm font-semibold text-navy-soft">
                    <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->timezone('Europe/Istanbul')->translatedFormat('j F Y') }}</time>
                </p>

                @if (filled($post->coverUrl()))
                    <x-image :src="$post->coverUrl('1440')" :srcset="$post->coverSrcset()" :alt="(string) $post->cover_alt" :redundant-with="$post->title" :eager="true" class="mt-6 w-full rounded-md" />
                @endif

                <x-rich-text :html="$post->body" class="mt-8" />

                @if ($sourceUrl !== null)
                    <p class="mt-8">
                        <x-button variant="outline" :href="$sourceUrl" target="_blank" rel="noopener noreferrer">Kaynağa Git</x-button>
                    </p>
                @endif
            </article>

            @if ($photos !== [])
                <section aria-labelledby="galeri-baslik" class="mt-12">
                    <h2 id="galeri-baslik" class="font-serif text-2xl text-navy">Fotoğraflar</h2>
                    <x-grid cols="3" class="mt-6">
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
                </section>
            @endif

            @if ($previous !== null || $next !== null)
                <nav aria-label="Haberler arası gezinme" class="mt-12 flex flex-wrap justify-between gap-4 border-t border-line pt-6">
                    @if ($previous !== null)
                        <a href="{{ $previous->url() }}" rel="prev" class="text-navy underline underline-offset-4">Önceki haber: {{ $previous->title }}</a>
                    @endif
                    @if ($next !== null)
                        <a href="{{ $next->url() }}" rel="next" class="ml-auto text-navy underline underline-offset-4">Sonraki haber: {{ $next->title }}</a>
                    @endif
                </nav>
            @endif

            @if ($related->isNotEmpty())
                <section aria-labelledby="ilgili-baslik" class="mt-12">
                    <h2 id="ilgili-baslik" class="font-serif text-2xl text-navy">Son haberler</h2>
                    <x-grid cols="3" class="mt-6">
                        @foreach ($related as $item)
                            <li>
                                <x-card
                                    :href="$item->url()"
                                    :title="$item->title"
                                    :date="$item->published_at"
                                    :image-src="$item->coverUrl()"
                                    :image-srcset="$item->coverSrcset()"
                                    :image-alt="(string) $item->cover_alt"
                                />
                            </li>
                        @endforeach
                    </x-grid>
                </section>
            @endif
        </x-container>
    </x-section>
</x-layouts::site>
