{{--
    "Neler Sunuyoruz": the services of the association as a grid of text items, no icon (Efe's directive of 2026-11-30).
    Each item has a thick navy line on top, a serif xl title and a base description. An item with a link is clickable as a whole
    (one link in the title, stretched with after:inset-0); one without is plain text.

    services  list of array{title: string, description: string, link: ?string} (HomeContent::services()).
    level     heading level of the item titles (default 3).

    Four columns from 1024 px (two rows for eight items), two on a tablet, one on a phone. Print it under the section heading.
--}}
@props(['services' => [], 'level' => 3])

@php
    $services = array_values($services instanceof \Illuminate\Support\Collection ? $services->all() : (array) $services);
    $heading = 'h'.min(6, max(2, (int) $level));
@endphp

@if ($services !== [])
    <ul data-services-grid role="list" {{ $attributes->class('grid gap-x-6 gap-y-12 md:grid-cols-2 lg:grid-cols-4 xl:gap-x-8') }}>
        @foreach ($services as $service)
            <li @class([
                'group relative min-w-0 border-t-4 border-navy pt-6',
                'has-focus-visible:outline-2 has-focus-visible:outline-offset-4 has-focus-visible:outline-navy' => filled($service['link'] ?? null),
            ])>
                <{{ $heading }} class="font-serif text-xl font-semibold tracking-tight break-words text-navy">
                    @if (filled($service['link'] ?? null))
                        <a href="{{ $service['link'] }}" class="underline decoration-transparent decoration-2 underline-offset-4 transition-colors duration-200 group-hover:decoration-current group-has-focus-visible:decoration-current after:absolute after:inset-0 focus-visible:outline-none">{{ $service['title'] }}</a>
                    @else
                        {{ $service['title'] }}
                    @endif
                </{{ $heading }}>
                <p class="mt-3 text-base break-words text-ink">{{ $service['description'] }}</p>
            </li>
        @endforeach
    </ul>
@endif
