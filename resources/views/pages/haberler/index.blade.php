{{--
    News list: the type pills, then (on the first page) the latest item as a big feature card and the rest in three columns.
    A picture is shown whole (blurred copy behind, object-contain: posters and logos), by <x-card>.

    $posts        LengthAwarePaginator<Post>   12 per page, newest first
    $type         ?PostType                    the active ?tur= filter
    $types        list<PostType>
    $breadcrumbs  list<array{label, url}>
--}}
@php
    $options = [['label' => 'Tümü', 'href' => route('haberler.index', absolute: false), 'active' => $type === null]];

    foreach ($types as $option) {
        $options[] = ['label' => $option->getLabel(), 'href' => route('haberler.index', ['tur' => $option->value], absolute: false), 'active' => $type === $option];
    }

    $items = $posts->getCollection();
    $feature = $posts->currentPage() === 1 ? $items->first() : null;
    $rest = $feature === null ? $items : $items->slice(1)->values();
@endphp
<x-layouts::site title="Haberler" description="MÜMDER haberleri ve duyuruları.">
    <x-page-header title="Haberler" lead="Dernekten haberler ve duyurular." :breadcrumbs="$breadcrumbs" />

    <x-section tone="white" :sheet="true" labelledby="haber-listesi">
        <x-container>
            <h2 id="haber-listesi" class="sr-only">Haber listesi</h2>

            <x-content.filter-pills label="Tür süzgeci" :options="$options" class="mb-8 md:mb-10" />

            @if ($items->isEmpty())
                <x-content.empty-state
                    :title="$type === null ? 'Henüz haber yok' : 'Bu türde haber yok'"
                    :text="$type === null ? 'Yayımlanan haberler ve duyurular burada listelenir. Biraz sonra yeniden bakabilirsiniz.' : 'Seçtiğiniz türde yayımlanmış kayıt bulunmuyor. Tüm haberlere ya da etkinliklere göz atabilirsiniz.'"
                >
                    @if ($type !== null)
                        <x-button :href="route('haberler.index', absolute: false)">Tüm haberleri gör</x-button>
                    @endif
                    <x-button variant="outline" href="/faaliyetler/etkinlikler">Etkinlikler</x-button>
                </x-content.empty-state>
            @else
                @if ($feature !== null)
                    <div data-news-feature class="@container mb-6 lg:mb-8">
                        <x-card
                            variant="feature"
                            :href="$feature->url()"
                            :title="$feature->title"
                            :date="$feature->published_at"
                            :excerpt="$feature->excerptText()"
                            :image-src="$feature->coverUrl('1440')"
                            :image-srcset="$feature->coverSrcset()"
                            :image-alt="(string) $feature->cover_alt"
                            :poster="filled($feature->coverUrl()) ? $feature->coverIsPoster() : null"
                            :eager="true"
                            :level="3"
                        />
                    </div>
                @endif

                @if ($rest->isNotEmpty())
                    <x-grid cols="3" class="gap-x-6 gap-y-6 lg:gap-x-8 lg:gap-y-8">
                        @foreach ($rest as $post)
                            <li class="min-w-0">
                                <x-card
                                    :href="$post->url()"
                                    :title="$post->title"
                                    :date="$post->published_at"
                                    :excerpt="$post->excerptText(120)"
                                    :image-src="$post->coverUrl()"
                                    :image-srcset="$post->coverSrcset()"
                                    :image-alt="(string) $post->cover_alt"
                                    :poster="filled($post->coverUrl()) ? $post->coverIsPoster() : null"
                                />
                            </li>
                        @endforeach
                    </x-grid>
                @endif

                <div class="mt-12 md:mt-16">{{ $posts->links() }}</div>
            @endif
        </x-container>
    </x-section>
</x-layouts::site>
