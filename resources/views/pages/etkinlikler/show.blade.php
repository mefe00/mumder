{{--
    One event: a dark header band (state badge, big serif title), the framed whole cover and the body in a reading column, and a
    side card with the date, the time, the end, the place and, when the event has them, the map and the registration link.

    $event        Event
    $hasEnded     bool   true: past event, false: upcoming or ongoing
    $breadcrumbs  list<array{label, url}>
--}}
@php
    $start = $event->starts_at->timezone('Europe/Istanbul');
    $end = $event->ends_at?->timezone('Europe/Istanbul');
    $hasTime = $start->format('H:i') !== '00:00';

    $rows = [['label' => 'Tarih', 'value' => $start->translatedFormat('j F Y, l'), 'datetime' => $start->toDateString()]];

    if ($hasTime) {
        $rows[] = ['label' => 'Saat', 'value' => $start->format('H:i'), 'datetime' => $start->toIso8601String()];
    }

    if ($end !== null) {
        $rows[] = ['label' => 'Bitiş', 'value' => $end->isSameDay($start) ? $end->format('H:i') : $end->translatedFormat('j F Y'.($end->format('H:i') !== '00:00' ? ', H:i' : '')), 'datetime' => $end->toIso8601String()];
    }

    if (filled($event->location)) {
        $rows[] = ['label' => 'Yer', 'value' => $event->location];
    }
@endphp
<x-layouts::site :title="$event->seoTitle()" :description="$event->seoDescription()" :image="$event->ogImageUrl()"
    :structured-data="\App\Support\SiteMetadata::event($event)" :breadcrumbs="$breadcrumbs">
    <x-content.detail-header :title="$event->title" :breadcrumbs="$breadcrumbs" :lead="$event->summary">
        <x-slot:meta>
            <x-content.badge :tone="$hasEnded ? 'glass' : 'gold'">{{ $hasEnded ? 'Geçmiş etkinlik' : 'Yaklaşan etkinlik' }}</x-content.badge>
            <time datetime="{{ $start->toDateString() }}" class="font-semibold text-white">{{ $start->translatedFormat('j F Y') }}</time>
        </x-slot:meta>
    </x-content.detail-header>

    <x-section tone="white" :sheet="true">
        <x-container>
            <div class="grid gap-x-12 gap-y-12 lg:grid-cols-12">
                <article class="min-w-0 lg:col-span-8">
                    <x-content.cover :src="$event->coverUrl('1440')" :srcset="$event->coverSrcset()" :alt="(string) $event->cover_alt" :title="$event->title" class="mb-10" />

                    <x-rich-text :html="$event->body" />
                </article>

                <div class="min-w-0 space-y-10 lg:col-span-4">
                    <x-content.facts title="Etkinlik bilgileri" tone="navy" :rows="$rows">
                        @if (filled($event->safeRegistrationUrl()) && ! $hasEnded)
                            <x-button variant="gold" :href="$event->safeRegistrationUrl()" target="_blank" rel="noopener noreferrer">
                                Kayıt ol
                                <x-icon name="external" />
                                <span class="sr-only">(yeni sekmede açılır)</span>
                            </x-button>
                        @endif
                        @if (filled($event->safeMapUrl()))
                            <x-button variant="ghost" :href="$event->safeMapUrl()" target="_blank" rel="noopener noreferrer">
                                Haritada göster
                                <x-icon name="external" />
                                <span class="sr-only">(yeni sekmede açılır)</span>
                            </x-button>
                        @endif
                    </x-content.facts>

                    <p>
                        <a href="{{ route('etkinlikler.index', absolute: false) }}" class="group inline-flex min-h-11 items-center gap-2 font-semibold text-navy transition-colors duration-200 hover:text-gold-deep">
                            <x-icon name="arrow-left" class="size-5" />
                            <span class="link-grow">Tüm etkinlikler</span>
                        </a>
                    </p>
                </div>
            </div>
        </x-container>
    </x-section>
</x-layouts::site>
