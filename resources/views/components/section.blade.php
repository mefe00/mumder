{{--
    Page band: 64 px of vertical space on mobile, 96 px from 768 px (the home page rhythm, Efe's directive of 2026-11-30), and a
    background tone that sets it apart from its neighbours. Name the heading with labelledby (the id of the band's heading).

    tone="white|muted|tint|navy|navy-dark" (tint = navy-tint). On navy and navy-dark (the Sayılarla MÜMDER surface) the text is white and the focus ring turns white (data-surface).
    The content goes into a <x-container> by the caller, so a band can hold full-bleed content too.
--}}
@props(['tone' => 'white', 'labelledby' => null])

@php
    $toneClass = match ($tone) {
        'white' => 'bg-white',
        'muted' => 'bg-surface-muted',
        'tint' => 'bg-navy-tint',
        'navy' => 'bg-navy text-white',
        'navy-dark' => 'bg-navy-dark text-white',
        default => throw new \InvalidArgumentException("Unknown section tone [{$tone}]."),
    };
@endphp

<section
    {{ $attributes->class(['py-16 md:py-24', $toneClass]) }}
    @if (in_array($tone, ['navy', 'navy-dark'], true)) data-surface="dark" @endif
    @if (filled($labelledby)) aria-labelledby="{{ $labelledby }}" @endif
>
    {{ $slot }}
</section>
