{{--
    Accessible news slider (WAI-ARIA APG carousel pattern), the strongest first impression of the home page (Efe's
    directive of 2026-11-30). Behaviour lives in resources/js/components/slider.js (Alpine.data('slider')) and
    slider-dots.js (Alpine.data('sliderDots')); this file only prints the markup, with plain property and method names.

    slides   list of array{href, title, date: ?CarbonInterface, excerpt: ?string, imageSrc: ?string,
             imageSrcset: ?string, imageAlt: ?string}. Picture URLs come from the model (coverUrl('1440'), coverSrcset()).
    label    accessible name of the carousel (default "Öne çıkan haberler").
    level    heading level of the slide titles (default 2).

    Layout: a framed card (24 px corners, layered shadow) as wide as its container, as high as the window allows (h-hero:
    the window minus the floating header, 34 to 46 rem; 30 to 36 rem on a phone), so nothing jumps while it moves. Put it in a
    grid beside the event card (<x-card variant="spot">) or alone. The picture is shown whole, never cropped: its blurred copy fills the
    card and the picture itself is object-contain. A soft navy-deep gradient rises from the bottom so the white text keeps its
    contrast on any picture. Text bottom left: date (on a white chip), headline (3xl, three lines at most), excerpt (lg, two lines,
    not on a phone) and a gold "Haberi oku" button look. The whole slide is one link (on the title); the button look is only paint.
    Controls along the bottom (44 px and up): pause, the progress dots, then previous and next on the right (not on a phone).
    A slide without a cover is navy, with the same layout.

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

    $control = 'inline-flex size-11 shrink-0 items-center justify-center rounded-full border-2 border-white/80 bg-navy-deep/70 text-white transition-colors duration-200 hover:border-white hover:bg-white hover:text-navy';
@endphp

@if ($count > 0)
    <section
        {{ $attributes->class('relative h-hero overflow-hidden rounded-xl bg-navy-deep text-white shadow-card') }}
        @if ($multiple) x-data="slider" x-bind="region" data-slider @endif
        aria-roledescription="carousel"
        aria-label="{{ $label }}"
        data-surface="dark"
    >
        <div @if ($multiple) :aria-live="live" @endif aria-live="off" class="size-full">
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
                    @class(['group relative isolate size-full overflow-hidden', 'ground-deep' => ! $hasCover])
                >
                    @if ($hasCover)
                        <div data-slide-media class="media-frame absolute inset-0 bg-navy-deep">
                            <x-image :src="$slide['imageSrc']" alt="" aria-hidden="true" data-media-blur class="media-blur" />
                            <x-image
                                :src="$slide['imageSrc']"
                                :srcset="$slide['imageSrcset'] ?? null"
                                sizes="(min-width: 64rem) 50rem, 100vw"
                                :alt="$slide['imageAlt'] ?? ''"
                                :redundant-with="$slide['title']"
                                :eager="$loop->first"
                                class="media-main transition-transform duration-200 motion-safe:group-hover:scale-103 motion-safe:group-has-focus-visible:scale-103"
                            />
                        </div>
                        <div data-slide-shade aria-hidden="true" class="shade-bottom absolute inset-0"></div>
                    @endif

                    {{-- Keyboard focus: a white line with a navy-dark outline, visible on any picture. --}}
                    <div aria-hidden="true" class="pointer-events-none absolute inset-3 rounded-lg border-2 border-white opacity-0 outline-2 outline-navy-dark transition-opacity duration-200 group-has-focus-visible:opacity-100"></div>

                    {{-- A positioned block with z-index: the stretched title link then spans the whole slide. --}}
                    <div class="absolute inset-x-0 bottom-0 z-10 flex max-w-4xl min-w-0 flex-col items-start p-6 pb-24 md:p-10 md:pb-28">
                        @if ($day)
                            <p><span class="inline-block rounded-full bg-white px-4 py-1 text-sm font-semibold text-navy"><time datetime="{{ $day->toDateString() }}">{{ $day->translatedFormat('j F Y') }}</time></span></p>
                        @endif

                        <{{ $heading }} class="mt-4 line-clamp-3 font-serif text-3xl font-semibold break-words text-white">
                            <a
                                href="{{ $slide['href'] }}"
                                class="underline decoration-transparent decoration-2 underline-offset-8 transition-colors duration-200 group-hover:decoration-gold-light group-has-focus-visible:decoration-gold-light after:absolute after:inset-0 focus-visible:outline-none"
                            >{{ $slide['title'] }}</a>
                        </{{ $heading }}>

                        @if (filled($slide['excerpt'] ?? null))
                            <p class="mt-4 hidden max-w-2xl line-clamp-2 text-lg text-white md:block">{{ $slide['excerpt'] }}</p>
                        @endif

                        <span aria-hidden="true" class="mt-6 inline-flex min-h-12 items-center justify-center gap-2 rounded-full bg-gold px-6 text-base font-semibold text-navy-deep transition-colors duration-200 group-hover:bg-gold-light">
                            Haberi oku
                            <x-icon name="arrow-right" class="nudge size-5" />
                        </span>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($multiple)
            {{-- Hidden until Alpine has started: without scripts these buttons would do nothing. --}}
            <div x-cloak data-slider-controls class="pointer-events-none absolute inset-x-0 bottom-0 z-20 flex items-center justify-between gap-3 p-4 md:px-8 md:pb-6">
                <div class="pointer-events-auto flex min-w-0 items-center gap-1">
                    <button type="button" x-show="canAutoplay" :aria-label="toggleLabel" aria-label="Durdur" @click="toggle" class="{{ $control }}">
                        <span x-show="playing"><x-icon name="pause" class="size-4" /></span>
                        <span x-show="stopped" x-cloak><x-icon name="play" class="size-4" /></span>
                    </button>

                    <div x-data="sliderDots" data-running="false" class="slider-dots flex min-w-0 items-center" role="group" aria-label="Haber seçimi">
                        @foreach ($slides as $slide)
                            <button type="button" data-dot data-index="{{ $loop->index }}" @click="go" aria-current="{{ $loop->first ? 'true' : 'false' }}" aria-label="{{ $loop->iteration }}. slayt: {{ $slide['title'] }}" class="slider-dot flex h-11 w-8 items-center transition-all duration-200 aria-[current=true]:w-12 sm:aria-[current=true]:w-20">
                                <span class="relative block h-1.5 w-full overflow-hidden rounded-full bg-white/45">
                                    <span class="slider-dot-fill absolute inset-0 bg-gold-light"></span>
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="pointer-events-auto hidden items-center gap-2 sm:flex">
                    <button type="button" aria-label="Önceki slayt" @click="prev" class="{{ $control }}">
                        <x-icon name="arrow-left" class="size-5" />
                    </button>
                    <button type="button" aria-label="Sonraki slayt" @click="next" class="{{ $control }}">
                        <x-icon name="arrow-right" class="size-5" />
                    </button>
                </div>
            </div>
        @endif
    </section>
@endif
