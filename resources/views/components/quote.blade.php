{{--
    Pull quote (the president's message): a large serif quotation (2xl, 34 px), the opening mark as a text glyph (not an icon), and under it
    a round photo (96 px, 112 px from 768 px: "fotoğraf küçülsün"), the name, the role and a link. Without a photo the initials
    stand in the circle (<x-initials>).

    text       the quotation (2xl serif, navy, at most 896 px wide).
    name, role who said it; the role is optional.
    photo-src, photo-alt  the photo from the model (photoUrl()). The name is printed beside it, so the alt is "" unless given.
    href       optional; adds the "Mesajın tamamı" link (link-label changes the words).
--}}
@props(['text', 'name', 'role' => null, 'photoSrc' => null, 'photoAlt' => '', 'href' => null, 'linkLabel' => 'Mesajın tamamı'])

<figure {{ $attributes->class(['max-w-4xl']) }}>
    <blockquote>
        <span aria-hidden="true" class="block h-12 font-serif text-4xl leading-none text-navy-soft">“</span>
        <p class="break-words font-serif text-2xl text-navy">{{ $text }}</p>
    </blockquote>

    <figcaption class="mt-8 flex items-center gap-5 md:gap-6">
        @if (filled($photoSrc))
            <div data-quote-photo class="size-24 shrink-0 overflow-hidden rounded-full bg-white md:size-28">
                <x-image :src="$photoSrc" sizes="7rem" :alt="$photoAlt ?? ''" class="size-full object-cover object-top" />
            </div>
        @else
            <div data-initials aria-hidden="true" class="flex size-24 shrink-0 items-center justify-center rounded-full bg-white font-serif text-2xl font-semibold text-navy md:size-28"><x-initials :name="$name" /></div>
        @endif

        <div class="min-w-0">
            <p data-quote-name class="break-words text-lg font-semibold text-ink">{{ $name }}</p>
            @if (filled($role))
                <p data-quote-role class="break-words text-base text-ink-muted">{{ $role }}</p>
            @endif
            @if (filled($href))
                <a href="{{ $href }}" class="mt-1 inline-flex min-h-11 items-center gap-2 text-base font-semibold text-navy underline decoration-transparent decoration-2 underline-offset-4 transition-colors duration-200 hover:decoration-current">
                    {{ $linkLabel }}
                    <x-icon name="arrow-right" class="size-4" />
                </a>
            @endif
        </div>
    </figcaption>
</figure>
