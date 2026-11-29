{{--
    Responsive image. Give it the URL from the model (coverUrl(), coverSrcset(), photoUrl() …), never a path of
    your own. Prints nothing without a src, so a missing cover never leaves a broken image.

    alt        always printed. Describe the picture; the empty alt="" marks a decorative one.
    redundant-with  the text printed next to the picture (card title, slide title). When the alt text equals it, or is
               the beginning of it (ignoring case), the alt is dropped to "": a screen reader would otherwise read
               the same words twice. The one place where this rule lives; pass the title wherever a cover_alt is used.
    eager      false: loading="lazy". true: the image above the fold, fetchpriority="high" and no lazy loading.
    width/height  written when given. Without them the wrapper reserves the space with an aspect-* class.
    sizes      with a srcset it falls back to 100vw; pass the real slot width when it is narrower.
--}}
@props(['src' => null, 'srcset' => null, 'sizes' => null, 'alt' => '', 'redundantWith' => null, 'width' => null, 'height' => null, 'eager' => false])

@php
    $normalize = fn (?string $text): string => mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', (string) $text)));

    $alt = trim((string) $alt);

    if ($alt !== '' && filled($redundantWith)) {
        $spoken = $normalize($alt);
        $printed = $normalize($redundantWith);

        if ($spoken === $printed || str_starts_with($printed, $spoken)) {
            $alt = '';
        }
    }
@endphp

@if (filled($src))
    <img
        src="{{ $src }}"
        @if (filled($srcset)) srcset="{{ $srcset }}" sizes="{{ filled($sizes) ? $sizes : '100vw' }}" @endif
        alt="{{ $alt }}"
        @if (filled($width)) width="{{ $width }}" @endif
        @if (filled($height)) height="{{ $height }}" @endif
        @if ($eager) fetchpriority="high" @else loading="lazy" @endif
        decoding="async"
        {{ $attributes }}
    >
@endif
