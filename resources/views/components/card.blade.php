{{--
    The one card of the site (news and every other teaser): picture, date, title, excerpt. The whole card is
    clickable through a single link in the heading, stretched with after:inset-0; there is no second link or button inside.

    variant="default"   large picture 3:2 on top, title xl (26 px), date, excerpt.
    variant="feature"   picture 16:10 and the text in one row from 1024 px (picture 7/12, text 5/12 with a 3xl title), stacked below.
                        The big card at the top of <x-news-layout>.
    variant="compact"   horizontal: small 4:3 picture on the left, date and title lg on the right, no excerpt.

    Without an image the card turns typographic: navy surface, white serif title (2xl, feature 3xl), date and excerpt in
    navy-tint, date, title and excerpt as one block centred in the card, and no empty picture box (character directive 2). Cards in one grid keep the same height (h-full, flex-col);
    title and excerpt stop at three lines.

    Hover and keyboard focus use one rule (150-200 ms): the picture grows by 3 % inside its box (only when the
    visitor has not asked for less motion), the title gets an underline, and a keyboard focus draws a ring around the whole card.

    level      heading level of the title (default 3).
    image-alt  the cover's alt text; <x-image> drops it to alt="" when it only repeats the title printed beside the picture.
    eager      true for a picture above the fold.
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
])

@php
    in_array($variant, ['default', 'feature', 'compact'], true)
        || throw new \InvalidArgumentException("Unknown card variant [{$variant}].");

    $hasImage = filled($imageSrc);
    $heading = 'h'.min(6, max(2, (int) $level));
    $compact = $variant === 'compact';
    $feature = $variant === 'feature';

    $day = $date === null ? null : \Illuminate\Support\Carbon::instance($date)->timezone('Europe/Istanbul');

    $sizes = $imageSizes ?? match ($variant) {
        'feature' => '(min-width: 64rem) 44rem, 100vw',
        'compact' => '10rem',
        default => '(min-width: 64rem) 24rem, (min-width: 40rem) 50vw, 100vw',
    };

    // Typographic cards have no picture to carry them, so their headline is one step bigger.
    $titleSize = match (true) {
        $feature && $hasImage => 'text-2xl lg:text-3xl',
        $feature => 'text-3xl',
        $compact && $hasImage => 'text-lg',
        $compact => 'text-xl',
        $hasImage => 'text-xl',
        default => 'text-2xl',
    };

    $rootClasses = [
        'group relative flex h-full rounded-md',
        'has-focus-visible:outline-2 has-focus-visible:outline-offset-4 has-focus-visible:outline-navy in-data-[surface=dark]:has-focus-visible:outline-white',
        'flex-col' => ! $compact,
        'lg:flex-row lg:items-center lg:gap-10' => $feature && $hasImage,
        'flex-row items-center gap-4' => $compact && $hasImage,
        'flex-col justify-center bg-navy p-6 transition-colors duration-200 hover:bg-navy-dark md:p-8' => ! $hasImage,
        'min-h-56' => ! $hasImage && $variant === 'default',
        'min-h-80 md:p-10' => ! $hasImage && $feature,
        'p-5 md:p-6' => ! $hasImage && $compact,
    ];
@endphp

<article
    {{ $attributes->class($rootClasses) }}
    data-variant="{{ $variant }}"
    @if (! $hasImage) data-card="typographic" data-surface="dark" @endif
>
    @if ($hasImage)
        <div
            data-card-media
            @class([
                'overflow-hidden rounded-md bg-navy-tint',
                'aspect-3/2' => ! $compact && ! $feature,
                'aspect-16/10 lg:w-7/12 lg:shrink-0' => $feature,
                'aspect-4/3 w-28 shrink-0 sm:w-40' => $compact,
            ])
        >
            <x-image
                :src="$imageSrc"
                :srcset="$imageSrcset"
                :sizes="$sizes"
                :alt="$imageAlt ?? ''"
                :redundant-with="$title"
                :eager="$eager"
                class="size-full object-cover transition-transform duration-200 motion-safe:group-hover:scale-103 motion-safe:group-has-focus-visible:scale-103"
            />
        </div>
    @endif

    <div @class([
        'flex min-w-0 flex-1 flex-col',
        'mt-5' => $hasImage && ! $compact,
        'lg:mt-0' => $feature && $hasImage,
        'justify-center' => ($compact && $hasImage) || ! $hasImage,
    ])>
        @if ($day)
            <p class="text-sm font-semibold">
                <time datetime="{{ $day->toDateString() }}" @class(['text-navy-soft' => $hasImage, 'text-navy-tint' => ! $hasImage])>{{ $day->translatedFormat('j F Y') }}</time>
            </p>
        @endif

        <div @class(['mt-1' => $day && $hasImage, 'mt-3' => $day && ! $hasImage])>
            <{{ $heading }} @class([
                'break-words font-serif font-semibold tracking-tight',
                'line-clamp-3' => ! ($feature && $hasImage),
                'line-clamp-3 lg:line-clamp-4' => $feature && $hasImage,
                $titleSize,
                'text-navy' => $hasImage,
                'text-white' => ! $hasImage,
            ])>
                <a
                    href="{{ $href }}"
                    class="underline decoration-transparent decoration-2 underline-offset-4 transition-colors duration-200 group-hover:decoration-current group-has-focus-visible:decoration-current after:absolute after:inset-0 after:rounded-md focus-visible:outline-none"
                >{{ $title }}</a>
            </{{ $heading }}>

            @if (filled($excerpt) && ! $compact)
                <p @class(['mt-3 line-clamp-3 text-base', 'text-ink' => $hasImage, 'text-navy-tint' => ! $hasImage])>{{ $excerpt }}</p>
            @endif
        </div>
    </div>
</article>
