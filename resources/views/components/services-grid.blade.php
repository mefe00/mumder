{{--
    "Neler Sunuyoruz": the services of the association as an editorial numbered list, no icon and no tiles (Efe's directive of
    2026-11-30, revised by task T5). Each item has a gold serif numeral on the left; on the right a serif navy title and under it the
    full description in ink-muted (never cut to equalise heights). Items are parted by a thin line-cool rule under a navy rule on top.
    An item with a link makes its title the link (stretched over the whole item, gold on hover, an arrow that nudges); one without
    is plain text.

    services  list of array{title: string, description: string, link: ?string} (HomeContent::services()).
    level     heading level of the item titles (default 3).

    Two columns from 1024 px, one on a phone and a tablet. Print it under the section heading.
--}}
@props(['services' => [], 'level' => 3])

@php
    $services = array_values($services instanceof \Illuminate\Support\Collection ? $services->all() : (array) $services);
    $heading = 'h'.min(6, max(2, (int) $level));
@endphp

@if ($services !== [])
    <ol data-services-grid role="list" {{ $attributes->class('grid border-t-2 border-navy lg:grid-cols-2 lg:gap-x-16') }}>
        @foreach ($services as $service)
            @php $linked = filled($service['link'] ?? null); @endphp
            <li class="row group relative flex min-w-0 gap-5 border-b border-line-cool py-5 md:gap-7">
                <span aria-hidden="true" class="w-11 shrink-0 font-serif text-3xl leading-none font-semibold text-gold-deep md:w-14">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                <div class="min-w-0">
                    <{{ $heading }} class="font-serif text-xl font-semibold break-words text-navy">
                        @if ($linked)
                            <a href="{{ $service['link'] }}" class="stretch inline-flex items-baseline gap-2 transition-colors duration-200 group-hover:text-gold-deep">
                                <span class="link-grow">{{ $service['title'] }}</span>
                                <x-icon name="arrow-right" class="nudge size-5 shrink-0 self-center" />
                            </a>
                        @else
                            {{ $service['title'] }}
                        @endif
                    </{{ $heading }}>
                    <p class="mt-2 text-base break-words text-ink-muted">{{ $service['description'] }}</p>
                </div>
            </li>
        @endforeach
    </ol>
@endif
