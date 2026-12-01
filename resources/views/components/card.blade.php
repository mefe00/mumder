{{--
    The one card of the site (news, events and every other teaser): picture, date, title, excerpt. The whole card is
    clickable through a single link in the heading, stretched with after:inset-0; there is no second link or button inside.
    Rounded (16 px), white, with a layered navy shadow that deepens on hover (direction D, SPEC §5).

    variant="default"   picture 16:10 on top, title xl (26 px), date, excerpt.
    variant="feature"   picture 16:10 and the text side by side once the card is 42 rem wide (container query: put the card in a
                        wrapper with class "@container"; <x-news-layout> does), stacked below. The big card at the top of <x-news-layout>.
    variant="compact"   horizontal: small 4:3 picture on the left, date and title lg on the right, no excerpt.
    variant="spot"      a tall teaser for the side of a hero (the latest or next event): the picture fills the space above, then a
                        label chip, the title, the date and the place, and the closing words (cta) in text. Needs label; meta and cta are optional.

    poster     what the picture is (null = unknown, true = a poster or logo, false = a photo; the models know it: coverIsPoster()).
               false: the photo fills the frame (object-cover), no blurred copy.
               true:  shown whole, never cropped (object-contain); the frame behind it is its own blurred copy darkened with navy
                      (.media-poster), so no pale bands. The feature card narrows its picture side to 2/5, the spot gets a squarer frame.
               null:  as before: shown whole over a blurred copy on white.
    The blurred copy is aria-hidden, empty alt, marked data-media-blur.
    Without an image the card turns typographic: navy surface, white serif title (2xl, feature 3xl), date and excerpt in
    navy-line, date, title and excerpt as one block centred in the card, and no empty picture box. Cards in one grid keep the same height (h-full, flex-col);
    title and excerpt stop at three lines.

    Hover and keyboard focus use one rule (150-200 ms): the picture grows by 3 % inside its box (only when the
    visitor has not asked for less motion), the title gets an underline, and a keyboard focus draws a ring around the whole card.

    level      heading level of the title (default 3).
    image-alt  the cover's alt text; <x-image> drops it to alt="" when it only repeats the title printed beside the picture.
    eager      true for a picture above the fold.
    label, meta, cta  the spot variant's chip, place line and closing words.
--}}
@props([
    'href',
    'title',
    'date' => null,
    'excerpt' => null,
    'imageSrc' => null,
    'imageSrcset' => null,
    'imageAlt' => '',
    'imageSizes' => null,
    'eager' => false,
    'variant' => 'default',
    'level' => 3,
    'label' => null,
    'meta' => null,
    'cta' => null,
    'poster' => null,
])

@php
    in_array($variant, ['default', 'feature', 'compact', 'spot'], true)
        || throw new \InvalidArgumentException("Unknown card variant [{$variant}].");

    $hasImage = filled($imageSrc);
    $heading = 'h'.min(6, max(2, (int) $level));
    $compact = $variant === 'compact';
    $feature = $variant === 'feature';
    $spot = $variant === 'spot';
    $isPoster = $poster === true;
    $isPhoto = $poster === false;

    $day = $date === null ? null : \Illuminate\Support\Carbon::instance($date)->timezone('Europe/Istanbul');

    $sizes = $imageSizes ?? match ($variant) {
        'feature' => '(min-width: 64rem) 28rem, 100vw',
        'compact' => '10rem',
        'spot' => '(min-width: 64rem) 24rem, (min-width: 48rem) 40vw, 100vw',
        default => '(min-width: 64rem) 22rem, (min-width: 40rem) 45vw, 100vw',
    };

    // Typographic cards have no picture to carry them, so their headline is one step bigger.
    $titleSize = match (true) {
        $feature && $hasImage => 'text-2xl',
        $feature => 'text-3xl',
        $compact && $hasImage => 'text-lg',
        $compact => 'text-xl',
        $hasImage => 'text-xl',
        default => 'text-2xl',
    };

    $mainClass = \Illuminate\Support\Arr::toCssClasses([
        'media-main transition-transform duration-200 motion-safe:group-hover:scale-103 motion-safe:group-has-focus-visible:scale-103',
        'object-cover' => $isPhoto,
        // The feature poster must not stretch the card to its own height: the picture lies inside the frame, the text sets the height.
        '@2xl:absolute @2xl:inset-0' => $feature && $isPoster,
    ]);

    $rootClasses = [
        'group relative flex h-full rounded-lg shadow-card lift',
        'has-focus-visible:outline-2 has-focus-visible:outline-offset-4 has-focus-visible:outline-navy in-data-[surface=dark]:has-focus-visible:outline-white',
        'flex-col' => ! $compact,
        'overflow-hidden bg-white ring-1 ring-line-cool' => $hasImage || $spot,
        '@2xl:flex-row @2xl:items-stretch' => $feature && $hasImage,
        'flex-row items-center gap-4 p-3' => $compact && $hasImage,
        'rounded-xl md:flex-row lg:flex-col' => $spot,
        'flex-col justify-center bg-navy p-6 transition-colors duration-200 hover:bg-navy-dark md:p-8' => ! $hasImage && ! $spot,
        'min-h-56' => ! $hasImage && $variant === 'default',
        'min-h-80 md:p-10' => ! $hasImage && $feature,
        'p-5 md:p-6' => ! $hasImage && $compact,
    ];
@endphp

<article
    {{ $attributes->class($rootClasses) }}
    data-variant="{{ $variant }}"
    @if (! $hasImage && ! $spot) data-card="typographic" data-surface="dark" @endif
>
    @if ($hasImage)
        <div
            data-card-media
            @if ($poster !== null) data-poster="{{ $isPoster ? 'true' : 'false' }}" @endif
            @class([
                'media-frame',
                'media-poster' => $isPoster,
                'aspect-16/10' => ! $compact && ! $spot && ! $feature,
                'aspect-16/10 @2xl:aspect-auto @2xl:min-h-72 @2xl:w-3/5 @2xl:shrink-0' => $feature && ! $isPoster,
                'aspect-4/3 @2xl:aspect-auto @2xl:min-h-96 @2xl:w-2/5 @2xl:shrink-0' => $feature && $isPoster,
                'aspect-4/3 w-28 shrink-0 rounded-md sm:w-40' => $compact,
                'aspect-4/3 md:aspect-auto md:w-2/5 md:shrink-0 lg:min-h-0 lg:w-auto lg:flex-1' => $spot && ! $isPoster,
                'aspect-square md:aspect-auto md:w-2/5 md:shrink-0 lg:min-h-0 lg:w-auto lg:flex-1' => $spot && $isPoster,
            ])
        >
            @unless ($isPhoto)
                <x-image :src="$imageSrc" alt="" aria-hidden="true" data-media-blur class="media-blur" />
            @endunless
            <x-image
                :src="$imageSrc"
                :srcset="$imageSrcset"
                :sizes="$sizes"
                :alt="$imageAlt ?? ''"
                :redundant-with="$title"
                :eager="$eager"
                :class="$mainClass"
            />
        </div>
    @endif

    <div @class([
        'flex min-w-0 flex-1 flex-col',
        'p-6' => $hasImage && ! $compact && ! $feature,
        'p-6 @2xl:justify-center @2xl:p-8' => $feature && $hasImage,
        'justify-center' => ($compact && $hasImage) || ! $hasImage,
        'gap-3 p-6 md:flex-1 lg:flex-none' => $spot,
    ])>
        @if ($spot && filled($label))
            <p><span class="inline-block rounded-full bg-sky px-4 py-1 text-sm font-semibold text-navy">{{ $label }}</span></p>
        @endif

        @if ($day && ! $spot)
            <p class="text-sm font-semibold">
                <time datetime="{{ $day->toDateString() }}" @class(['text-gold-deep' => $hasImage, 'text-navy-line' => ! $hasImage])>{{ $day->translatedFormat('j F Y') }}</time>
            </p>
        @endif

        <div @class(['mt-1' => $day && $hasImage && ! $spot, 'mt-3' => $day && ! $hasImage])>
            <{{ $heading }} @class([
                'break-words font-serif font-semibold',
                'line-clamp-3' => ! ($feature && $hasImage),
                'line-clamp-3 @2xl:line-clamp-4' => $feature && $hasImage,
                $titleSize,
                'text-navy' => $hasImage || $spot,
                'text-white' => ! $hasImage && ! $spot,
            ])>
                <a
                    href="{{ $href }}"
                    class="underline decoration-transparent decoration-2 underline-offset-4 transition-colors duration-200 group-hover:decoration-current group-has-focus-visible:decoration-current after:absolute after:inset-0 after:rounded-lg focus-visible:outline-none"
                >{{ $title }}</a>
            </{{ $heading }}>

            @if (filled($excerpt) && ! $compact && ! $spot)
                <p @class(['mt-3 line-clamp-3 text-base', 'text-ink-muted' => $hasImage, 'text-navy-line' => ! $hasImage])>{{ $excerpt }}</p>
            @endif
        </div>

        @if ($spot)
            @if ($day || filled($meta))
                <p class="text-base text-ink-muted">
                    @if ($day)<time datetime="{{ $day->toDateString() }}">{{ $day->translatedFormat('j F Y') }}</time>@endif
                    @if ($day && filled($meta)), @endif
                    @if (filled($meta)){{ $meta }}@endif
                </p>
            @endif

            @if (filled($cta))
                <span aria-hidden="true" class="mt-auto inline-flex items-center gap-2 pt-2 text-base font-semibold text-navy group-hover:text-gold-deep">
                    {{ $cta }}
                    <x-icon name="arrow-right" class="nudge size-5" />
                </span>
            @endif
        @endif
    </div>
</article>
