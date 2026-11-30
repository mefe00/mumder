{{--
    Pull quote (the president's message): a large serif quotation, the opening mark as a text glyph (not an icon), and under it
    a round 64 px photo, the name, the role and a link. Without a photo the initials stand in the circle (<x-initials>).

    text       the quotation (2xl serif, navy, at most 768 px wide).
    name, role who said it; the role is optional.
    photo-src, photo-alt  the photo from the model (photoUrl()). The name is printed beside it, so the alt is "" unless given.
    href       optional; adds the "Mesajın tamamı" link (link-label changes the words).
--}}
@props(['text', 'name', 'role' => null, 'photoSrc' => null, 'photoAlt' => '', 'href' => null, 'linkLabel' => 'Mesajın tamamı'])

<figure {{ $attributes->class(['max-w-3xl']) }}>
    <blockquote>
        <span aria-hidden="true" class="block h-10 font-serif text-4xl leading-none text-navy-soft">“</span>
        <p class="break-words font-serif text-2xl text-navy">{{ $text }}</p>
    </blockquote>

    <figcaption class="mt-8 flex items-center gap-4">
        @if (filled($photoSrc))
            <div data-quote-photo class="size-16 shrink-0 overflow-hidden rounded-full bg-navy-tint">
                <x-image :src="$photoSrc" sizes="4rem" :alt="$photoAlt ?? ''" class="size-full object-cover object-top" />
            </div>
        @else
            <div data-initials aria-hidden="true" class="flex size-16 shrink-0 items-center justify-center rounded-full bg-navy-tint font-serif text-xl font-semibold text-navy"><x-initials :name="$name" /></div>
        @endif

        <div class="min-w-0">
            <p data-quote-name class="break-words text-base font-semibold text-ink">{{ $name }}</p>
            @if (filled($role))
                <p data-quote-role class="break-words text-sm text-ink-muted">{{ $role }}</p>
            @endif
            @if (filled($href))
                <a href="{{ $href }}" class="mt-1 inline-flex min-h-11 items-center gap-2 font-medium text-navy underline decoration-transparent decoration-2 underline-offset-4 transition-colors duration-200 hover:decoration-current">
                    {{ $linkLabel }}
                    <x-icon name="arrow-right" class="size-4" />
                </a>
            @endif
        </div>
    </figcaption>
</figure>
