{{--
    Pull quote (the president's message): a large serif quotation, the opening mark as a gold text glyph (not an icon), and under it
    the name, the role and a link.

    variant  inline (default): the quotation (2xl serif, navy, at most 896 px wide), then a round photo (96 px, 112 px from
             768 px) beside the name. Without a photo the initials stand in the circle (<x-initials>).
             portrait: a split row (direction D): a round portrait (square box, rounded full, 240 px on a phone and centred, 320 px from 1024 px;
             the photo is scaled up 10 % to cut off the white ring that is part of the source file)
             with a gold disc pushed out behind it to the lower right (the same look as the president on /hakkimizda/baskandan-mesaj),
             beside it the gold bar, the section heading (title), the quotation (quote size) and the caption
             under a gold line. Needs title; level sets its heading level (default 2); id its id. Without a photo, initials on a navy
             ground fill the portrait. Use it inside a <x-container>; the caller names the section with the same id.
    text       the quotation.
    name, role who said it; the role is optional.
    photo-src, photo-alt  the photo from the model (photoUrl()). The name is printed beside it, so the alt is "" unless given.
    href       optional; adds the "Mesajın tamamı" link (link-label changes the words).
--}}
@props(['text', 'name', 'role' => null, 'photoSrc' => null, 'photoAlt' => '', 'href' => null, 'linkLabel' => 'Mesajın tamamı', 'variant' => 'inline', 'title' => null, 'level' => 2, 'id' => null])

@php
    in_array($variant, ['inline', 'portrait'], true)
        || throw new \InvalidArgumentException("Unknown quote variant [{$variant}].");

    $heading = 'h'.min(6, max(2, (int) $level));
@endphp

@if ($variant === 'portrait')
    <div {{ $attributes->class('flex flex-col items-center gap-10 lg:flex-row lg:gap-16') }}>
        <div class="relative w-full max-w-60 shrink-0 pr-3 pb-3 lg:w-80 lg:max-w-none lg:pr-4 lg:pb-4">
            <div aria-hidden="true" class="absolute top-4 right-0 bottom-0 left-4 rounded-full bg-gold"></div>
            <div data-quote-photo class="relative aspect-square overflow-hidden rounded-full bg-navy-dark shadow-lift">
                @if (filled($photoSrc))
                    <x-image :src="$photoSrc" sizes="(min-width: 64rem) 20rem, 15rem" :alt="$photoAlt ?? ''" class="size-full scale-110 object-cover object-center" />
                @else
                    <div data-initials aria-hidden="true" class="ground-deep flex size-full items-center justify-center font-serif text-glyph font-semibold text-gold-light"><x-initials :name="$name" /></div>
                @endif
            </div>
        </div>

        <figure class="min-w-0 flex-1 self-stretch lg:self-center">
            <span aria-hidden="true" class="title-bar"></span>
            @if (filled($title))
                <{{ $heading }} @if (filled($id)) id="{{ $id }}" @endif class="mt-4 text-3xl text-navy">{{ $title }}</{{ $heading }}>
            @endif
            <blockquote class="mt-6">
                <span aria-hidden="true" class="block h-16 font-serif text-glyph leading-none font-semibold text-gold md:h-20">“</span>
                <p class="break-words font-serif text-quote text-navy">{{ $text }}</p>
            </blockquote>
            <figcaption class="mt-8 border-t-2 border-gold pt-6">
                <p data-quote-name class="break-words font-serif text-xl font-semibold text-navy">{{ $name }}</p>
                @if (filled($role))
                    <p data-quote-role class="break-words text-base text-ink-muted">{{ $role }}</p>
                @endif
                @if (filled($href))
                    <a href="{{ $href }}" class="group mt-3 inline-flex min-h-11 items-center gap-2 font-semibold text-navy transition-colors duration-200 hover:text-gold-deep">
                        <span class="link-grow">{{ $linkLabel }}</span>
                        <x-icon name="arrow-right" class="nudge size-5" />
                    </a>
                @endif
            </figcaption>
        </figure>
    </div>
@else
    <figure {{ $attributes->class(['max-w-4xl']) }}>
        <blockquote>
            <span aria-hidden="true" class="block h-12 font-serif text-4xl leading-none text-gold">“</span>
            <p class="break-words font-serif text-2xl text-navy">{{ $text }}</p>
        </blockquote>

        <figcaption class="mt-8 flex items-center gap-5 md:gap-6">
            @if (filled($photoSrc))
                <div data-quote-photo class="size-24 shrink-0 overflow-hidden rounded-full bg-white shadow-card md:size-28">
                    <x-image :src="$photoSrc" sizes="7rem" :alt="$photoAlt ?? ''" class="size-full object-cover object-top" />
                </div>
            @else
                <div data-initials aria-hidden="true" class="flex size-24 shrink-0 items-center justify-center rounded-full bg-white font-serif text-2xl font-semibold text-navy shadow-card md:size-28"><x-initials :name="$name" /></div>
            @endif

            <div class="min-w-0">
                <p data-quote-name class="break-words text-lg font-semibold text-ink">{{ $name }}</p>
                @if (filled($role))
                    <p data-quote-role class="break-words text-base text-ink-muted">{{ $role }}</p>
                @endif
                @if (filled($href))
                    <a href="{{ $href }}" class="mt-1 inline-flex min-h-11 items-center gap-2 text-base font-semibold text-navy underline decoration-gold decoration-2 underline-offset-4 transition-colors duration-200 hover:text-gold-deep">
                        {{ $linkLabel }}
                        <x-icon name="arrow-right" class="size-4" />
                    </a>
                @endif
            </div>
        </figcaption>
    </figure>
@endif
