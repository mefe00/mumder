{{--
    Person card: square photo, name and role. With an href the whole card is clickable through one link on the name.
    Without a photo the initials of the name stand on a muted surface; there is never a broken image or an empty box.

    The photo gets alt="" because the name is printed right under it; a link around the card is named by the name only.
    Put the card in a <li> of <x-grid>. Name and role are printed as stored.
--}}
@props(['name', 'role' => null, 'photoSrc' => null, 'photoSrcset' => null, 'photoAlt' => '', 'href' => null])

@php
    // Initials: first letter of the first and the last word; words that end in "." ("Av.", "Dr.") are titles and are skipped.
    $words = collect(preg_split('/\s+/u', trim($name)))
        ->filter(fn ($word) => $word !== '' && ! str_ends_with($word, '.'))
        ->values();

    $letters = $words->count() > 1
        ? mb_substr($words->first(), 0, 1).mb_substr($words->last(), 0, 1)
        : mb_substr((string) $words->first(), 0, 1);

    // Turkish capitals: i becomes İ and ı becomes I (mb_strtoupper alone gives I for both).
    $initials = mb_strtoupper(str_replace(['i', 'ı'], ['İ', 'I'], $letters));
@endphp

<article {{ $attributes->class([
    'group relative flex h-full flex-col rounded-md',
    'has-focus-visible:outline-2 has-focus-visible:outline-offset-4 has-focus-visible:outline-navy',
]) }}>
    @if (filled($photoSrc))
        <div data-person-photo class="aspect-square overflow-hidden rounded-md bg-surface-muted">
            <x-image
                :src="$photoSrc"
                :srcset="$photoSrcset"
                sizes="(min-width: 80rem) 14rem, (min-width: 64rem) 17rem, (min-width: 48rem) 15rem, 50vw"
                :alt="$photoAlt ?? ''"
                class="size-full object-cover object-top transition-transform duration-200 motion-safe:group-hover:scale-[1.03] motion-safe:group-has-focus-visible:scale-[1.03]"
            />
        </div>
    @else
        <div data-initials aria-hidden="true" class="flex aspect-square items-center justify-center rounded-md border border-line bg-surface-muted font-serif text-3xl font-semibold text-navy">{{ $initials }}</div>
    @endif

    <div class="mt-3 min-w-0">
        <p class="break-words text-base font-semibold text-ink">
            @if (filled($href))
                <a
                    href="{{ $href }}"
                    class="underline decoration-transparent decoration-2 underline-offset-4 transition-colors duration-200 group-hover:decoration-current group-has-focus-visible:decoration-current after:absolute after:inset-0 after:rounded-md focus-visible:outline-none"
                >{{ $name }}</a>
            @else
                {{ $name }}
            @endif
        </p>
        @if (filled($role))
            <p class="mt-1 break-words text-sm text-ink-muted">{{ $role }}</p>
        @endif
    </div>
</article>
