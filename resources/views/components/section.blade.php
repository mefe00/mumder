{{--
    Page band: 48 px of vertical space on mobile, 64 px from 768 px, and a background tone that sets it
    apart from its neighbours. Name the heading with labelledby (the id of the band's heading).

    tone="white|muted|navy". On navy the text is white and the focus ring turns white (data-surface).
    The content goes into a <x-container> by the caller, so a band can hold full-bleed content too.
--}}
@props(['tone' => 'white', 'labelledby' => null])

@php
    $toneClass = match ($tone) {
        'white' => 'bg-white',
        'muted' => 'bg-surface-muted',
        'navy' => 'bg-navy text-white',
        default => throw new \InvalidArgumentException("Unknown section tone [{$tone}]."),
    };
@endphp

<section
    {{ $attributes->class(['py-12 md:py-16', $toneClass]) }}
    @if ($tone === 'navy') data-surface="dark" @endif
    @if (filled($labelledby)) aria-labelledby="{{ $labelledby }}" @endif
>
    {{ $slot }}
</section>
