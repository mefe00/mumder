{{--
    Alumni stories list: story cards (cover shown whole, date, title, excerpt). While there is no story (the archive is ready, the
    stories are not) a calm panel explains and points to the alumni and the news.

    $stories      LengthAwarePaginator<AlumniStory>   12 per page, newest first (alumnus.person loaded)
    $breadcrumbs  list<array{label, url}>
--}}
<x-layouts::site title="Mezun Hikâyeleri" description="MÜMDER mezunlarının hikâyeleri.">
    <x-page-header title="Mezun Hikâyeleri" lead="Mezunlarımızın kendi sözleriyle başarı hikâyeleri." :breadcrumbs="$breadcrumbs" />

    <x-section tone="white" :sheet="true" labelledby="hikaye-listesi">
        <x-container>
            <h2 id="hikaye-listesi" class="sr-only">Hikâyeler</h2>

            @if ($stories->isEmpty())
                <x-content.empty-state title="Henüz hikâye yok" text="Mezunlarımızın yolculuklarını anlatan hikâyeler yakında burada yayımlanacak. Bu arada değerli mezunlarımızı tanıyabilir ve son haberlere göz atabilirsiniz.">
                    <x-button href="/mezunlar/degerli-mezunlarimiz">Değerli Mezunlarımız</x-button>
                    <x-button variant="outline" href="/medya/haberler">Haberler</x-button>
                </x-content.empty-state>
            @else
                <x-grid cols="3" class="gap-x-6 gap-y-6 lg:gap-x-8 lg:gap-y-8">
                    @foreach ($stories as $story)
                        <li class="min-w-0">
                            <x-card
                                :href="$story->url()"
                                :title="$story->title"
                                :date="$story->published_at"
                                :excerpt="$story->excerpt"
                                :image-src="$story->coverUrl()"
                                :image-srcset="$story->coverSrcset()"
                                :image-alt="(string) $story->cover_alt"
                                :poster="filled($story->coverUrl()) ? $story->coverIsPoster() : null"
                            />
                        </li>
                    @endforeach
                </x-grid>

                <div class="mt-12 md:mt-16">{{ $stories->links() }}</div>
            @endif
        </x-container>
    </x-section>
</x-layouts::site>
