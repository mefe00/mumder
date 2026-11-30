{{--
    Accessible news slider (WAI-ARIA APG carousel pattern), the strongest first impression of the home page (Efe's
    directive of 2026-11-30). Behaviour lives in resources/js/components/slider.js (Alpine.data('slider')); this file only
    prints the markup, with plain property and method names.

    slides   list of array{href, title, date: ?CarbonInterface, excerpt: ?string, imageSrc: ?string,
             imageSrcset: ?string, imageAlt: ?string}. Picture URLs come from the model (coverUrl('1440'), coverSrcset()).
    label    accessible name of the carousel (default "Öne çıkan haberler").
    level    heading level of the slide titles (default 2).

    Layout: put it outside a container, it is full-bleed. Every slide is as high as the window allows (h-hero: 78 % of the window
    between 560 and 720 px; on a phone 70 % and at least 460 px), so nothing jumps while it moves. The picture fills the slide;
    a soft navy-dark gradient rises from the bottom (90 % to clear at the top, the upper third stays open) so the white text
    keeps its contrast on any photograph. Text bottom left: date (on a solid navy-dark chip, so its contrast never depends on the photograph), headline (3xl, 4xl from 1024 px, three lines at most),
    excerpt (lg, two lines, not on a phone) and a "Haberi oku" button look. The whole slide is one link (on the title); the
    button look is only paint. Controls bottom right on the picture: previous, counter, next, pause (44 px and up).
    A slide without a cover is navy-dark, with the same layout.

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

    $control = 'inline-flex size-11 items-center justify-center rounded-md border border-white bg-navy-dark/70 text-white transition-colors duration-150 hover:bg-white hover:text-navy';
@endphp

@if ($count > 0)
    <section
        {{ $attributes->class('relative bg-navy-dark text-white') }}
        @if ($multiple) x-data="slider" x-bind="region" @endif
        aria-roledescription="carousel"
        aria-label="{{ $label }}"
        data-surface="dark"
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
                    class="group relative flex h-hero overflow-hidden bg-navy-dark"
                >
                    @if ($hasCover)
                        <div data-slide-media class="absolute inset-0">
                            <x-image
                                :src="$slide['imageSrc']"
                                :srcset="$slide['imageSrcset'] ?? null"
                                sizes="100vw"
                                :alt="$slide['imageAlt'] ?? ''"
                                :redundant-with="$slide['title']"
                                :eager="$loop->first"
                                class="size-full object-cover transition-transform duration-200 motion-safe:group-hover:scale-103 motion-safe:group-has-focus-visible:scale-103"
                            />
                        </div>
                        <div data-slide-shade aria-hidden="true" class="absolute inset-0 bg-linear-to-t from-navy-dark/90 via-navy-dark/65 via-65% to-transparent"></div>
                    @endif

                    {{-- Keyboard focus: a white line with a navy-dark outline, visible on any photograph. --}}
                    <div aria-hidden="true" class="pointer-events-none absolute inset-3 rounded-md border-2 border-white opacity-0 outline-2 outline-navy-dark transition-opacity duration-150 group-has-focus-visible:opacity-100"></div>

                    {{-- A flex item with z-index, not "relative": the stretched title link then spans the whole slide. --}}
                    <x-container class="z-10 flex h-full w-full flex-col justify-end pb-24 lg:pb-16">
                        <div class="max-w-4xl min-w-0">
                            @if ($day)
                                <p><span class="inline-block rounded-sm bg-navy-dark px-3 py-0.5 text-sm font-semibold text-white"><time datetime="{{ $day->toDateString() }}">{{ $day->translatedFormat('j F Y') }}</time></span></p>
                            @endif

                            <{{ $heading }} class="mt-2 line-clamp-3 font-serif text-3xl font-semibold tracking-tight break-words text-white lg:text-4xl">
                                <a
                                    href="{{ $slide['href'] }}"
                                    class="underline decoration-transparent decoration-2 underline-offset-8 transition-colors duration-200 group-hover:decoration-current group-has-focus-visible:decoration-current after:absolute after:inset-0 focus-visible:outline-none"
                                >{{ $slide['title'] }}</a>
                            </{{ $heading }}>

                            @if (filled($slide['excerpt'] ?? null))
                                <p class="mt-4 hidden max-w-2xl line-clamp-2 text-lg text-white md:block">{{ $slide['excerpt'] }}</p>
                            @endif

                            <span aria-hidden="true" class="mt-6 inline-flex min-h-14 items-center justify-center gap-2 rounded-md border border-white bg-white px-8 text-lg font-semibold text-navy transition-colors duration-150 group-hover:bg-navy-tint">
                                Haberi oku
                                <x-icon name="arrow-right" class="size-5" />
                            </span>
                        </div>
                    </x-container>
                </div>
            @endforeach
        </div>

        @if ($multiple)
            {{-- Hidden until Alpine has started: without scripts these buttons would do nothing. --}}
            <div x-cloak data-slider-controls class="pointer-events-none absolute inset-x-0 bottom-6 z-10 lg:bottom-16">
                <x-container class="flex justify-end">
                    <div class="pointer-events-auto flex items-center gap-2 lg:h-14">
                        <button type="button" aria-label="Önceki slayt" @click="prev" class="{{ $control }}">
                            <x-icon name="arrow-left" class="size-5" />
                        </button>
                        <p x-text="counter" class="min-w-14 text-center text-sm font-semibold text-white tabular-nums">1 / {{ $count }}</p>
                        <button type="button" aria-label="Sonraki slayt" @click="next" class="{{ $control }}">
                            <x-icon name="arrow-right" class="size-5" />
                        </button>
                        <button type="button" x-show="canAutoplay" :aria-label="toggleLabel" aria-label="Durdur" @click="toggle" class="inline-flex min-h-11 items-center gap-2 rounded-md border border-white bg-navy-dark/70 px-3 text-sm font-semibold text-white transition-colors duration-150 hover:bg-white hover:text-navy">
                            <span x-show="playing"><x-icon name="pause" class="size-4" /></span>
                            <span x-show="stopped" x-cloak><x-icon name="play" class="size-4" /></span>
                            <span x-text="toggleLabel" class="max-sm:sr-only">Durdur</span>
                        </button>
                    </div>
                </x-container>
            </div>
        @endif
    </section>
@endif
