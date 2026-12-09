{{--
    Person card: photo, name and role. With an href the whole card is clickable through one link on the name.
    Without a photo the initials of the name stand on a sky surface; there is never a broken image or an empty box.

    shape  card (default): a square photo with rounded corners (16 px) and a layered shadow, name and role under it, left-aligned.
           portrait: the same card with a 4:5 upright photo (the board pages: four across on a wide screen, so the page stays short);
           the initials placeholder keeps the same 4:5 box.
           round: a round portrait with a ring, name and role centred under it (the home page's "Değerli Mezunlarımız"; at most 11 rem wide).
    Both shapes work on a light ground and inside a dark surface (data-surface="dark"): the text and the ring turn light there.

    The photo gets alt="" because the name is printed right under it; a link around the card is named by the name only.
    Put the card in a <li> of <x-grid>. Name and role are printed as stored.
--}}
@props(['name', 'role' => null, 'photoSrc' => null, 'photoSrcset' => null, 'photoAlt' => '', 'href' => null, 'shape' => 'card', 'biography' => null, 'biographyId' => null])

@php
    $round = match ($shape) {
        'card', 'portrait' => false,
        'round' => true,
        default => throw new \InvalidArgumentException("Unknown person card shape [{$shape}]."),
    };

    $ratio = $shape === 'portrait' ? 'aspect-4/5' : 'aspect-square';

    $frame = $round
        ? 'mx-auto w-full max-w-44 rounded-full ring-2 ring-navy-line ring-offset-4 ring-offset-paper transition-shadow duration-200 group-hover:ring-gold in-data-[surface=dark]:ring-white/85 in-data-[surface=dark]:ring-offset-navy-dark in-data-[surface=dark]:group-hover:ring-gold'
        : 'rounded-lg shadow-card';

    $nameClass = 'break-words font-semibold text-ink in-data-[surface=dark]:text-white '.($round ? 'font-serif text-lg' : 'text-base');
@endphp

<article {{ $attributes->class([
    'group relative flex h-full flex-col rounded-lg',
    'has-focus-visible:outline-2 has-focus-visible:outline-offset-4 has-focus-visible:outline-navy in-data-[surface=dark]:has-focus-visible:outline-white',
    'items-center text-center' => $round,
]) }}>
    @if (filled($photoSrc))
        <div data-person-photo @class(['overflow-hidden bg-sky', $ratio, $frame])>
            <x-image
                :src="$photoSrc"
                :srcset="$photoSrcset"
                sizes="(min-width: 80rem) 14rem, (min-width: 64rem) 17rem, (min-width: 48rem) 15rem, 50vw"
                :alt="$photoAlt ?? ''"
                class="size-full object-cover object-top transition-transform duration-200 motion-safe:group-hover:scale-103 motion-safe:group-has-focus-visible:scale-103"
            />
        </div>
    @else
        <div data-initials aria-hidden="true" @class(['flex items-center justify-center bg-sky font-serif text-3xl font-semibold text-navy', $ratio, $frame])><x-initials :name="$name" /></div>
    @endif

    <div @class(['min-w-0', 'mt-4' => ! $round, 'mt-6' => $round])>
        @if ($biography !== null && $biographyId !== null)
            <x-person-biography :id="$biographyId" :name="$name" :biography="$biography" :class="$nameClass.' [&>button]:after:absolute [&>button]:after:inset-0'" />
        @else
            <p class="{{ $nameClass }}">
                @if (filled($href))
                    <a
                        href="{{ $href }}"
                        class="underline decoration-transparent decoration-2 underline-offset-4 transition-colors duration-200 group-hover:decoration-gold group-has-focus-visible:decoration-gold after:absolute after:inset-0 after:rounded-lg focus-visible:outline-none"
                    >{{ $name }}</a>
                @else
                    {{ $name }}
                @endif
            </p>
        @endif
        @if (filled($role))
            <p class="mt-1 break-words text-sm text-ink-muted in-data-[surface=dark]:text-navy-line">{{ $role }}</p>
        @endif
    </div>
</article>
