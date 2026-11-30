{{--
    "Sayılarla MÜMDER": the strongest moment of the home page. A navy-dark surface, a white 3xl heading, and the figures
    as a description list: <dt> is the label, <dd> the figure; the figure shows on top (flex-col-reverse), the reader
    hears label then figure. 4xl white serif figures, 14 px navy-tint labels with wide letter spacing.

    title  section heading (h2; level="3" lowers it).
    stats  list of array{value: string, label: string}. Two columns up to 1024 px (2×2 for four), one row from 1024 px
           (up to four columns). A line above each cell on small screens, a vertical line between cells from 1024 px.
    id     id of the heading. Default: "stat-band-" and the slug of the title, the same on every render.
    eyebrow  optional slot printed above the heading inside the band (a small label; the previews put the "Yer tutucu" note there).
    A figure that is too wide for its cell breaks inside the word (break-words) and, below 368 px, steps down to 3xl.
    Prints nothing without stats.
--}}
@props(['title', 'stats' => [], 'level' => 2, 'id' => null])

@php
    $stats = array_values($stats instanceof \Illuminate\Support\Collection ? $stats->all() : (array) $stats);
    $heading = 'h'.min(6, max(2, (int) $level));
    $headingId = filled($id) ? $id : 'stat-band-'.(\Illuminate\Support\Str::slug($title) ?: 'section');

    $columns = match (min(count($stats), 4)) {
        1 => 'lg:grid-cols-1',
        2 => 'lg:grid-cols-2',
        3 => 'lg:grid-cols-3',
        default => 'lg:grid-cols-4',
    };
@endphp

@if ($stats !== [])
    <x-section tone="navy-dark" :labelledby="$headingId" {{ $attributes }}>
        <x-container>
            @if (isset($eyebrow) && trim((string) $eyebrow) !== '')
                {{ $eyebrow }}
            @endif
            <{{ $heading }} id="{{ $headingId }}" class="max-w-3xl text-3xl tracking-tight text-white">{{ $title }}</{{ $heading }}>

            <dl @class(['mt-10 grid grid-cols-2 gap-x-4 gap-y-8 sm:gap-x-6', $columns, 'lg:gap-y-10' => count($stats) > 4])>
                @foreach ($stats as $stat)
                    <div @class([
                        'flex min-w-0 flex-col-reverse justify-end gap-2 border-t border-navy-soft pt-6',
                        'lg:border-t-0 lg:border-l lg:pt-0 lg:pl-6 lg:first:border-l-0 lg:first:pl-0',
                        'lg:nth-[4n+1]:border-l-0 lg:nth-[4n+1]:pl-0' => count($stats) > 4,
                    ])>
                        <dt class="text-sm tracking-wider break-words text-navy-tint">{{ $stat['label'] }}</dt>
                        <dd class="font-serif text-4xl font-semibold tabular-nums break-words text-white max-[23rem]:text-3xl">{{ $stat['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-container>
    </x-section>
@endif
