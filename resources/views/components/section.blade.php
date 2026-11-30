{{--
    Page band: 64 px of vertical space on mobile, 96 px from 768 px (Efe's directive of 2026-11-30), and a background tone that
    sets it apart from its neighbours. Name the heading with labelledby (the id of the band's heading).

    tone="paper|white|sand|sky|navy|navy-dark" (older names still work: muted = sand, tint = sky). On navy (a soft diagonal wash)
         and navy-dark the text is white and the focus ring turns light gold (data-surface).
    sheet  true: the band has rounded top corners (24 px) and slides 2 rem over the band before it, like stacked sheets (direction D).
         Use it from the second band of a page on; the band before it keeps 2 rem of padding to spare (the default 64/96 px does).
    The content goes into a <x-container> by the caller, so a band can hold full-bleed content too.
--}}
@props(['tone' => 'white', 'labelledby' => null, 'sheet' => false])

@php
    $toneClass = match ($tone) {
        'paper' => 'bg-paper',
        'white' => 'bg-white',
        'sand', 'muted' => 'bg-sand',
        'sky', 'tint' => 'bg-sky',
        'navy' => 'ground-navy text-white',
        'navy-dark' => 'bg-navy-dark text-white',
        default => throw new \InvalidArgumentException("Unknown section tone [{$tone}]."),
    };
@endphp

<section
    {{ $attributes->class(['py-16 md:py-24', 'sheet' => $sheet, $toneClass]) }}
    @if (in_array($tone, ['navy', 'navy-dark'], true)) data-surface="dark" @endif
    @if (filled($labelledby)) aria-labelledby="{{ $labelledby }}" @endif
>
    {{ $slot }}
</section>
