{{--
    Events list (skeleton).

    $upcoming     Collection<int, Event>      not ended yet, soonest first
    $past         LengthAwarePaginator<Event>  ended, newest first, 12 per page
    $breadcrumbs  list<array{label, url}>
--}}
<x-layouts::site title="Etkinlikler" description="MÜMDER etkinlikleri.">
    <x-page-header title="Etkinlikler" lead="Yaklaşan ve geçmiş etkinliklerimiz." :breadcrumbs="$breadcrumbs" />

    <x-section tone="white" labelledby="yaklasan-baslik">
        <x-container>
            <h2 id="yaklasan-baslik" class="font-serif text-2xl text-navy">Yaklaşan Etkinlikler</h2>

            @if ($upcoming->isEmpty())
                <p class="mt-6 text-ink-muted">Yaklaşan etkinlik yok.</p>
            @else
                <x-grid cols="3" class="mt-6">
                    @foreach ($upcoming as $event)
                        <li>
                            <x-card
                                :href="$event->url()"
                                :title="$event->title"
                                :date="$event->starts_at"
                                :excerpt="$event->location"
                                :image-src="$event->coverUrl()"
                                :image-srcset="$event->coverSrcset()"
                                :image-alt="(string) $event->cover_alt"
                            />
                        </li>
                    @endforeach
                </x-grid>
            @endif
        </x-container>
    </x-section>

    <x-section tone="muted" labelledby="gecmis-baslik">
        <x-container>
            <h2 id="gecmis-baslik" class="font-serif text-2xl text-navy">Geçmiş Etkinlikler</h2>

            @if ($past->isEmpty())
                <p class="mt-6 text-ink-muted">Geçmiş etkinlik yok.</p>
            @else
                <x-grid cols="3" class="mt-6">
                    @foreach ($past as $event)
                        <li>
                            <x-card
                                :href="$event->url()"
                                :title="$event->title"
                                :date="$event->starts_at"
                                :excerpt="$event->location"
                                :image-src="$event->coverUrl()"
                                :image-srcset="$event->coverSrcset()"
                                :image-alt="(string) $event->cover_alt"
                            />
                        </li>
                    @endforeach
                </x-grid>

                <div class="mt-10">{{ $past->links() }}</div>
            @endif
        </x-container>
    </x-section>
</x-layouts::site>
