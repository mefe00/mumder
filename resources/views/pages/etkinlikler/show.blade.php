{{--
    One event (skeleton).

    $event        Event
    $hasEnded     bool   true: past event, false: upcoming or ongoing
    $breadcrumbs  list<array{label, url}>
--}}
@php
    $start = $event->starts_at->timezone('Europe/Istanbul');
    $end = $event->ends_at?->timezone('Europe/Istanbul');
@endphp
<x-layouts::site :title="$event->seoTitle()" :description="$event->seoDescription()">
    <x-page-header :title="$event->title" :breadcrumbs="$breadcrumbs" />

    <x-section tone="white">
        <x-container>
            <article>
                <p class="font-semibold text-navy">{{ $hasEnded ? 'Geçmiş etkinlik' : 'Yaklaşan etkinlik' }}</p>

                <dl class="mt-4 space-y-2">
                    <div>
                        <dt class="inline font-semibold">Tarih ve saat:</dt>
                        <dd class="inline"><time datetime="{{ $start->toIso8601String() }}">{{ $start->translatedFormat('j F Y, H:i') }}</time></dd>
                    </div>
                    @if ($end !== null)
                        <div>
                            <dt class="inline font-semibold">Bitiş:</dt>
                            <dd class="inline"><time datetime="{{ $end->toIso8601String() }}">{{ $end->translatedFormat('j F Y, H:i') }}</time></dd>
                        </div>
                    @endif
                    @if (filled($event->location))
                        <div>
                            <dt class="inline font-semibold">Yer:</dt>
                            <dd class="inline">{{ $event->location }}</dd>
                        </div>
                    @endif
                </dl>

                @if (filled($event->coverUrl()))
                    <x-image :src="$event->coverUrl('1440')" :srcset="$event->coverSrcset()" :alt="(string) $event->cover_alt" :redundant-with="$event->title" :eager="true" class="mt-6 w-full rounded-md" />
                @endif

                <x-rich-text :html="$event->body" class="mt-8" />
            </article>
        </x-container>
    </x-section>
</x-layouts::site>
