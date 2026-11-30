{{--
    "Neler Sunuyoruz": the services of the association as a grid of coloured tiles, no icon (Efe's directive of 2026-11-30). Each
    tile has a serif numeral, a serif xl title and a base description; the tones cycle navy, sky, sand, white with a navy frame.
    A tile with a link is clickable as a whole (one link in the title, stretched with after:inset-0) and says "Ayrıntılar" with an
    arrow; one without is plain text. Tiles lift on hover.

    services  list of array{title: string, description: string, link: ?string} (HomeContent::services()).
    level     heading level of the item titles (default 3).

    Four columns from 1024 px (two rows for eight items), two on a tablet, one on a phone. Print it under the section heading.
--}}
@props(['services' => [], 'level' => 3])

@php
    $services = array_values($services instanceof \Illuminate\Support\Collection ? $services->all() : (array) $services);
    $heading = 'h'.min(6, max(2, (int) $level));

    // Tile tones: ground, numeral, title, text.
    $tones = [
        ['bg-navy text-white', 'text-gold-light', 'text-white', 'text-navy-line'],
        ['bg-sky text-navy', 'text-gold-deep', 'text-navy', 'text-ink-muted'],
        ['bg-sand text-navy', 'text-gold-deep', 'text-navy', 'text-ink-muted'],
        ['bg-white text-navy ring-2 ring-navy', 'text-gold-deep', 'text-navy', 'text-ink-muted'],
    ];
@endphp

@if ($services !== [])
    <ol data-services-grid role="list" {{ $attributes->class('grid gap-4 sm:grid-cols-2 lg:grid-cols-4 lg:gap-5') }}>
        @foreach ($services as $service)
            @php
                [$ground, $numeral, $titleTone, $textTone] = $tones[$loop->index % 4];
                $linked = filled($service['link'] ?? null);
            @endphp
            <li class="flex min-w-0">
                <div @class([
                    'group relative flex w-full flex-col rounded-lg p-7 shadow-card lift',
                    'has-focus-visible:outline-3 has-focus-visible:outline-offset-4 has-focus-visible:outline-navy' => $linked,
                    $ground,
                ])>
                    <span aria-hidden="true" class="font-serif text-numeral font-semibold {{ $numeral }}">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                    <{{ $heading }} class="mt-4 font-serif text-xl font-semibold break-words {{ $titleTone }}">
                        @if ($linked)
                            <a href="{{ $service['link'] }}" class="stretch focus-visible:outline-none">{{ $service['title'] }}</a>
                        @else
                            {{ $service['title'] }}
                        @endif
                    </{{ $heading }}>
                    <p class="mt-3 text-base break-words {{ $textTone }}">{{ $service['description'] }}</p>
                    @if ($linked)
                        <span aria-hidden="true" class="mt-auto inline-flex items-center gap-2 pt-5 font-semibold {{ $titleTone }}">
                            Ayrıntılar
                            <x-icon name="arrow-right" class="nudge size-5" />
                        </span>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>
@endif
