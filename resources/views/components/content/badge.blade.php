{{--
    A small pill label: the type of a news item, the status of a project, the photo count of an album, "PDF".
    Text only, no icon. 15 px, semibold.

    tone  sky (default; navy on sky), navy (white on navy), gold (navy-deep on gold), sand (navy on sand with a hairline),
          white (navy on white with a shadow: on a photograph), glass (white on a translucent white: on the dark header band).
--}}
@props(['tone' => 'sky'])

@php
    $toneClass = match ($tone) {
        'sky' => 'bg-sky text-navy',
        'navy' => 'bg-navy text-white',
        'gold' => 'bg-gold text-navy-deep',
        'sand' => 'bg-sand text-navy ring-1 ring-line',
        'white' => 'bg-white text-navy shadow-card',
        'glass' => 'bg-white/15 text-white ring-1 ring-white/50',
        default => throw new \InvalidArgumentException("Unknown badge tone [{$tone}]."),
    };
@endphp

<span {{ $attributes->class(['inline-flex min-h-8 items-center rounded-full px-4 py-1 text-sm font-semibold', $toneClass]) }}>{{ $slot }}</span>
