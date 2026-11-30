{{--
    "Sayılarla MÜMDER": the strongest moment of the home page. A navy surface (a soft diagonal wash), a gold bar and a white 3xl
    heading, and the figures as a description list: <dt> is the label, <dd> the figure; the figure shows on top (flex-col-reverse),
    the reader hears label then figure. Each figure sits in a rounded, faintly lit cell: a big gold-light serif figure (figure size),
    a navy-line label.

    title  section heading (h2; level="3" lowers it).
    stats  list of array{value: string, label: string}. Two columns up to 1024 px (2×2 for four), one row from 1024 px
           (up to four columns).
    id     id of the heading. Default: "stat-band-" and the slug of the title, the same on every render.
    sheet  true: rounded top corners that slide 2 rem over the band before (see <x-section>).
    eyebrow  optional slot printed above the heading inside the band (a small label).
    A figure that is too wide for its cell breaks inside the word (break-words) and, below 368 px, steps down to 3xl.
    Prints nothing without stats.
--}}
@props(['title', 'stats' => [], 'level' => 2, 'id' => null, 'sheet' => false])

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
    <x-section tone="navy" :sheet="$sheet" :labelledby="$headingId" {{ $attributes }}>
        <x-container>
            @if (isset($eyebrow) && trim((string) $eyebrow) !== '')
                {{ $eyebrow }}
            @endif
            <span aria-hidden="true" class="title-bar"></span>
            <{{ $heading }} id="{{ $headingId }}" class="mt-4 max-w-3xl text-3xl text-white">{{ $title }}</{{ $heading }}>

            <dl @class(['mt-10 grid grid-cols-2 gap-3 sm:gap-4 lg:mt-14', $columns, 'lg:gap-5' => count($stats) > 4])>
                @foreach ($stats as $stat)
                    <div class="flex min-w-0 flex-col-reverse justify-end gap-3 rounded-lg bg-white/7 p-5 ring-1 ring-white/15 sm:p-6 lg:p-8">
                        <dt class="text-base break-words text-navy-line">{{ $stat['label'] }}</dt>
                        <dd class="font-serif text-figure font-semibold tabular-nums break-words text-gold-light max-[23rem]:text-3xl">{{ $stat['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-container>
    </x-section>
@endif
