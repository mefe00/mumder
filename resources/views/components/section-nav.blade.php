{{--
    Navigation inside a section (the pages under one root page: Hakkımızda, Burs): <nav aria-label="Bölümdeki sayfalar"> with a list of links.
    From 1024 px it is a sticky white card in the side column (pages of the section stacked, the current one on a navy ground);
    below that it is one row of pills above the content that scrolls sideways and shows the current page in the middle
    (resources/js/components/section-nav.js). The links are in the order of the section; the current one carries aria-current="page".
    Prints nothing when the section has one page or none.

    items  list of array{label, url, active} (PageData's sectionNav).
    title  optional name of the section, printed at the top of the card (from 1024 px only; the pills need none).
    Put it first in the grid and give it the column classes (lg:col-span-3).
--}}
@props(['items' => [], 'title' => null])

@php
    $items = array_values($items instanceof \Illuminate\Support\Collection ? $items->all() : (array) $items);
@endphp

@if (count($items) > 1)
    <nav aria-label="Bölümdeki sayfalar" data-section-nav x-data="sectionNav" {{ $attributes->class(['min-w-0 lg:self-start stick-under-header']) }}>
        <div class="-mx-4 md:-mx-6 lg:mx-0 fit-under-header lg:rounded-lg lg:bg-white lg:p-4 lg:shadow-card lg:ring-1 lg:ring-line-cool">
            @if (filled($title))
                <p data-section-title class="mb-3 hidden px-3 lg:block">
                    <span aria-hidden="true" class="title-bar"></span>
                    <span class="mt-3 block font-serif text-lg font-semibold text-navy">{{ $title }}</span>
                </p>
            @endif

            <ul role="list" x-ref="list" class="relative flex snap-x gap-2 overflow-x-auto px-4 pb-2 md:px-6 lg:block lg:space-y-1 lg:overflow-visible lg:p-0">
                @foreach ($items as $item)
                    <li class="shrink-0 snap-start lg:shrink">
                        <a
                            href="{{ $item['url'] }}"
                            @if ($item['active']) aria-current="page" @endif
                            @class([
                                'flex min-h-11 items-center rounded-full px-4 py-2 text-base whitespace-nowrap transition-colors duration-200 lg:rounded-md lg:whitespace-normal',
                                'bg-navy font-semibold text-white' => $item['active'],
                                'bg-white text-navy ring-1 ring-line-cool hover:bg-sky lg:bg-transparent lg:ring-0' => ! $item['active'],
                            ])
                        >{{ $item['label'] }}</a>
                    </li>
                @endforeach
            </ul>
        </div>
    </nav>
@endif
