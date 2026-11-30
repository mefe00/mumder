{{--
    Accessible news slider (WAI-ARIA APG carousel pattern). Behaviour lives in resources/js/components/slider.js
    (Alpine.data('slider')); this file only prints the markup, with plain property and method names.

    slides   list of array{href, title, date: ?CarbonInterface, excerpt: ?string, imageSrc: ?string,
             imageSrcset: ?string, imageAlt: ?string}. Picture URLs come from the model (coverUrl(), coverSrcset()).
    label    accessible name of the carousel (default "Öne çıkan haberler").
    level    heading level of the slide titles (default 2).

    Layout (character directive 2, widened by Efe's browser check): picture 7/12 (16:10, at least 440 px high on desktop) and a navy-tint panel 5/12
    with a 3xl title. On mobile the picture sits on top. A slide without a cover has no picture: the panel takes
    the full width and the title is 4xl. The whole slide is one link (on the title); the controls sit below.

    Without JavaScript the first slide shows and its link works; the controls stay hidden (x-cloak). One slide: no controls.
    Moves by itself every 7 seconds, stops while the pointer or the keyboard focus is inside, and never moves by itself
    when the visitor prefers reduced motion.
--}}
@props(['slides', 'label' => 'Öne çıkan haberler', 'level' => 2])

@php
    $slides = array_values($slides instanceof \Illuminate\Support\Collection ? $slides->all() : (array) $slides);
    $count = count($slides);
    $heading = 'h'.min(6, max(2, (int) $level));
    $multiple = $count > 1;
@endphp

@if ($count > 0)
    <section
        {{ $attributes }}
        @if ($multiple) x-data="slider" x-bind="region" @endif
        aria-roledescription="carousel"
        aria-label="{{ $label }}"
    >
        <div @if ($multiple) :aria-live="live" @endif aria-live="off">
            @foreach ($slides as $slide)
                @php
                    $hasCover = filled($slide['imageSrc'] ?? null);
                    $day = ($slide['date'] ?? null) === null ? null : \Illuminate\Support\Carbon::instance($slide['date'])->timezone('Europe/Istanbul');
                @endphp
                <div
                    data-slide
                    role="group"
                    aria-roledescription="slide"
                    aria-label="{{ $loop->iteration }} / {{ $count }}"
                    @if (! $loop->first) hidden @endif
                    @class([
                        'group relative grid grid-cols-1 rounded-md',
                        'has-focus-visible:outline-2 has-focus-visible:outline-offset-4 has-focus-visible:outline-navy in-data-[surface=dark]:has-focus-visible:outline-white',
                        'lg:grid-cols-12',
                        'lg:min-h-110' => ! $hasCover,
                    ])
                >
                    @if ($hasCover)
                        <div data-slide-media class="relative aspect-16/10 w-full min-w-0 overflow-hidden rounded-t-md bg-navy-tint lg:col-span-7 lg:min-h-110 lg:self-stretch lg:rounded-l-md lg:rounded-tr-none">
                            <x-image
                                :src="$slide['imageSrc']"
                                :srcset="$slide['imageSrcset'] ?? null"
                                sizes="(min-width: 80rem) 44rem, (min-width: 64rem) 58vw, 100vw"
                                :alt="$slide['imageAlt'] ?? ''"
                                :redundant-with="$slide['title']"
                                :eager="$loop->first"
                                class="absolute inset-0 size-full object-cover transition-transform duration-200 motion-safe:group-hover:scale-103 motion-safe:group-has-focus-visible:scale-103"
                            />
                        </div>
                    @endif

                    <div
                        data-slide-panel
                        @class([
                            'flex flex-col justify-center bg-navy-tint p-6 md:p-8',
                            'rounded-b-md lg:col-span-5 lg:rounded-bl-none lg:rounded-r-md' => $hasCover,
                            'rounded-md lg:col-span-12 lg:p-12' => ! $hasCover,
                        ])
                    >
                        @if ($day)
                            <p class="text-sm text-navy-soft"><time datetime="{{ $day->toDateString() }}">{{ $day->translatedFormat('j F Y') }}</time></p>
                        @endif

                        <{{ $heading }} @class([
                            'mt-2 break-words font-serif font-semibold tracking-tight text-navy',
                            'text-3xl lg:line-clamp-4' => $hasCover,
                            'line-clamp-3 max-w-4xl text-4xl' => ! $hasCover,
                        ])>
                            <a
                                href="{{ $slide['href'] }}"
                                class="underline decoration-transparent decoration-2 underline-offset-4 transition-colors duration-200 group-hover:decoration-current group-has-focus-visible:decoration-current after:absolute after:inset-0 after:rounded-md focus-visible:outline-none"
                            >{{ $slide['title'] }}</a>
                        </{{ $heading }}>

                        @if (filled($slide['excerpt'] ?? null))
                            <p @class(['mt-4 line-clamp-3 text-base text-ink', 'max-w-2xl' => ! $hasCover])>{{ $slide['excerpt'] }}</p>
                        @endif

                        <span aria-hidden="true" class="mt-6 inline-flex items-center gap-2 text-base font-medium text-navy">
                            Haberi oku
                            <x-icon name="arrow-right" class="size-4" />
                        </span>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($multiple)
            {{-- Hidden until Alpine has started: without scripts these buttons would do nothing. --}}
            <div x-cloak data-slider-controls class="mt-4 lg:grid lg:grid-cols-12">
                <div :data-coverless="coverless" class="flex flex-wrap items-center gap-2 lg:col-span-5 lg:col-start-8 lg:px-8 data-[coverless=true]:lg:col-span-12 data-[coverless=true]:lg:col-start-1 data-[coverless=true]:lg:px-12">
                    <button type="button" aria-label="Önceki slayt" @click="prev" class="inline-flex size-11 items-center justify-center rounded-md border border-navy text-navy transition-colors duration-150 hover:bg-navy hover:text-white">
                        <x-icon name="arrow-left" class="size-5" />
                    </button>
                    <p x-text="counter" class="min-w-12 text-center text-sm tabular-nums text-ink">1 / {{ $count }}</p>
                    <button type="button" aria-label="Sonraki slayt" @click="next" class="inline-flex size-11 items-center justify-center rounded-md border border-navy text-navy transition-colors duration-150 hover:bg-navy hover:text-white">
                        <x-icon name="arrow-right" class="size-5" />
                    </button>
                    <button type="button" x-show="canAutoplay" :aria-label="toggleLabel" aria-label="Durdur" @click="toggle" class="inline-flex min-h-11 items-center gap-2 rounded-md border border-navy px-3 text-sm font-medium text-navy transition-colors duration-150 hover:bg-navy hover:text-white">
                        <span x-show="playing"><x-icon name="pause" class="size-4" /></span>
                        <span x-show="stopped" x-cloak><x-icon name="play" class="size-4" /></span>
                        <span x-text="toggleLabel">Durdur</span>
                    </button>
                </div>
            </div>
        @endif
    </section>
@endif
