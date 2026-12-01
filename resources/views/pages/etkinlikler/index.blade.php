{{--
    Events list: the upcoming events as big cards (a big date block, the time, the place), then the past ones in a grid with
    pagination. With nothing upcoming a calm panel says so and points on.

    $upcoming     Collection<int, Event>      not ended yet, soonest first
    $past         LengthAwarePaginator<Event>  ended, newest first, 12 per page
    $breadcrumbs  list<array{label, url}>
--}}
<x-layouts::site title="Etkinlikler" description="MÜMDER etkinlikleri.">
    <x-page-header title="Etkinlikler" lead="Yaklaşan ve geçmiş etkinliklerimiz." :breadcrumbs="$breadcrumbs" />

    <x-section tone="white" :sheet="true" labelledby="yaklasan-baslik">
        <x-container>
            <div class="mb-8 md:mb-10">
                <span aria-hidden="true" class="title-bar"></span>
                <h2 id="yaklasan-baslik" class="mt-4 font-serif text-3xl text-navy">Yaklaşan Etkinlikler</h2>
            </div>

            @if ($upcoming->isEmpty())
                <x-content.empty-state
                    :level="3"
                    title="Şu an planlanmış bir etkinlik yok"
                    text="Yeni etkinlikler belli olunca burada yer alacak. Bu arada geçmiş etkinliklere ve son haberlere göz atabilirsiniz."
                >
                    <x-button href="#gecmis-baslik">Geçmiş etkinlikler</x-button>
                    <x-button variant="outline" href="/medya/haberler">Haberler</x-button>
                </x-content.empty-state>
            @else
                <ul role="list" class="grid gap-6 lg:gap-8">
                    @foreach ($upcoming as $event)
                        <li class="min-w-0"><x-content.event-card :event="$event" /></li>
                    @endforeach
                </ul>
            @endif
        </x-container>
    </x-section>

    <x-section tone="sand" :sheet="true" labelledby="gecmis-baslik">
        <x-container>
            <div class="mb-8 md:mb-12">
                <span aria-hidden="true" class="title-bar"></span>
                <h2 id="gecmis-baslik" class="mt-4 font-serif text-3xl text-navy">Geçmiş Etkinlikler</h2>
            </div>

            @if ($past->isEmpty())
                <x-content.empty-state :level="3" title="Geçmiş etkinlik kaydı yok" text="Gerçekleşen etkinlikler tarihleriyle birlikte burada arşivlenir." />
            @else
                <x-grid cols="3" class="gap-x-6 gap-y-6 lg:gap-x-8 lg:gap-y-8">
                    @foreach ($past as $event)
                        <li class="min-w-0">
                            <x-card
                                :href="$event->url()"
                                :title="$event->title"
                                :date="$event->starts_at"
                                :excerpt="$event->location"
                                :image-src="$event->coverUrl()"
                                :image-srcset="$event->coverSrcset()"
                                :image-alt="(string) $event->cover_alt"
                                :poster="filled($event->coverUrl()) ? $event->coverIsPoster() : null"
                            />
                        </li>
                    @endforeach
                </x-grid>

                <div class="mt-12 md:mt-16">{{ $past->links() }}</div>
            @endif
        </x-container>
    </x-section>
</x-layouts::site>
