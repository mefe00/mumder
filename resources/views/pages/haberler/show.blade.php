{{--
    One news item: a dark header band (type badge, date, big serif title), the framed whole cover and the body in a reading column with
    a side column (the source button, the related items), the photos of the linked album as a mosaic with a viewer, and the
    previous / next cards.

    $post         Post
    $photos       list<array{url, srcset, alt, caption}>   photos of the linked published gallery
    $previous     ?Post   the listed post published just before
    $next         ?Post   the listed post published just after
    $related      Collection<int, Post>   the 3 latest other posts
    $sourceUrl    ?string   http(s) source link ("Kaynağa Git")
    $breadcrumbs  list<array{label, url}>
--}}
@php
    $day = $post->published_at->timezone('Europe/Istanbul');
@endphp
<x-layouts::site :title="$post->seoTitle()" :description="$post->seoDescription()" :image="$post->ogImageUrl()"
    social-type="article" :structured-data="\App\Support\SiteMetadata::article($post)" :breadcrumbs="$breadcrumbs">
    <x-content.detail-header :title="$post->title" :breadcrumbs="$breadcrumbs">
        <x-slot:meta>
            <x-content.badge tone="gold">{{ $post->type?->getLabel() ?? 'Haber' }}</x-content.badge>
            <time datetime="{{ $day->toDateString() }}" class="font-semibold text-white">{{ $day->translatedFormat('j F Y') }}</time>
        </x-slot:meta>
    </x-content.detail-header>

    <x-section tone="white" :sheet="true">
        <x-container>
            <div class="grid gap-x-12 gap-y-12 lg:grid-cols-12">
                <article class="min-w-0 lg:col-span-8">
                    <x-content.cover :src="$post->coverUrl('1440')" :srcset="$post->coverSrcset()" :alt="(string) $post->cover_alt" :title="$post->title" class="mb-10" />

                    <x-rich-text :html="$post->body" />
                </article>

                <div class="min-w-0 space-y-10 lg:col-span-4">
                    @if ($sourceUrl !== null)
                        <x-content.facts title="Haber kaynağı">
                            <p class="text-base text-ink-muted">Haberin yayımlandığı asıl kaynağa gidin.</p>
                            <x-button :href="$sourceUrl" target="_blank" rel="noopener noreferrer">
                                Kaynağa Git
                                <x-icon name="external" />
                                <span class="sr-only">(yeni sekmede açılır)</span>
                            </x-button>
                        </x-content.facts>
                    @endif

                    @if ($related->isNotEmpty())
                        <section aria-labelledby="ilgili-baslik">
                            <span aria-hidden="true" class="title-bar"></span>
                            <h2 id="ilgili-baslik" class="mt-4 font-serif text-xl text-navy">İlgili haberler</h2>
                            <ul role="list" class="mt-5 space-y-4">
                                @foreach ($related as $item)
                                    <li>
                                        <x-card
                                            variant="compact"
                                            :href="$item->url()"
                                            :title="$item->title"
                                            :date="$item->published_at"
                                            :image-src="$item->coverUrl()"
                                            :image-srcset="$item->coverSrcset()"
                                            :image-alt="(string) $item->cover_alt"
                                            :poster="$item->coverPoster()"
                                        />
                                    </li>
                                @endforeach
                            </ul>
                            <p class="mt-5">
                                <a href="{{ route('haberler.index', absolute: false) }}" class="group inline-flex min-h-11 items-center gap-2 font-semibold text-navy transition-colors duration-200 hover:text-gold-deep">
                                    <span class="link-grow">Tüm haberler</span>
                                    <x-icon name="arrow-right" class="nudge size-5" />
                                </a>
                            </p>
                        </section>
                    @endif
                </div>
            </div>
        </x-container>
    </x-section>

    @if ($photos !== [])
        <x-section tone="sand" :sheet="true" labelledby="galeri-baslik">
            <x-container>
                <div class="mb-8 md:mb-12">
                    <span aria-hidden="true" class="title-bar"></span>
                    <h2 id="galeri-baslik" class="mt-4 font-serif text-3xl text-navy">Fotoğraflar</h2>
                    <p class="mt-2 text-lg text-ink-muted">{{ count($photos) }} fotoğraf. Büyütmek için bir fotoğrafa tıklayın.</p>
                </div>

                <x-content.photo-grid :photos="$photos" :title="$post->title" :limit="7" />
            </x-container>
        </x-section>
    @endif

    @if ($previous !== null || $next !== null)
        <x-section tone="paper" :sheet="true" labelledby="gezinme-baslik">
            <x-container>
                <h2 id="gezinme-baslik" class="sr-only">Haberler arası gezinme</h2>
                <nav aria-labelledby="gezinme-baslik" class="grid gap-6 md:grid-cols-2">
                    @if ($previous !== null)
                        <a href="{{ $previous->url() }}" rel="prev" class="group lift flex min-h-32 flex-col rounded-lg bg-white p-6 shadow-card ring-1 ring-line-cool md:p-8">
                            <span class="inline-flex items-center gap-2 text-sm font-semibold text-gold-deep">
                                <x-icon name="arrow-left" class="size-5" />
                                Önceki haber
                            </span>
                            <span class="mt-2 font-serif text-xl font-semibold text-navy group-hover:text-gold-deep">{{ $previous->title }}</span>
                        </a>
                    @endif

                    @if ($next !== null)
                        <a href="{{ $next->url() }}" rel="next" class="group lift flex min-h-32 flex-col md:col-start-2 rounded-lg bg-white p-6 shadow-card ring-1 ring-line-cool md:items-end md:p-8 md:text-right">
                            <span class="inline-flex items-center gap-2 text-sm font-semibold text-gold-deep">
                                Sonraki haber
                                <x-icon name="arrow-right" class="size-5" />
                            </span>
                            <span class="mt-2 font-serif text-xl font-semibold text-navy group-hover:text-gold-deep">{{ $next->title }}</span>
                        </a>
                    @endif
                </nav>
            </x-container>
        </x-section>
    @endif
</x-layouts::site>
