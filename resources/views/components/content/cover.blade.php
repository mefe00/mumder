{{--
    The cover of a detail page, framed and shown whole (never cropped): the same picture, blurred, fills the frame behind it and the
    picture itself is object-contain (posters and logos are common). Rounded (24 px), with a soft shadow. Prints nothing without a src.

    src, srcset  the cover (coverUrl('1440'), coverSrcset()).
    alt          the cover's alt text; dropped to "" when it only repeats `title`, the heading printed beside it.
    title        the page title.
    eager        the picture is above the fold (default true: a detail cover is the first picture).
--}}
@props(['src' => null, 'srcset' => null, 'alt' => '', 'title' => null, 'eager' => true])

@if (filled($src))
    <figure {{ $attributes->class('media-frame aspect-16/10 rounded-xl shadow-card ring-1 ring-line-cool') }} data-cover>
        <x-image :src="$src" :srcset="$srcset" alt="" aria-hidden="true" data-media-blur class="media-blur" />
        <x-image
            :src="$src"
            :srcset="$srcset"
            sizes="(min-width: 64rem) 48rem, 100vw"
            :alt="(string) $alt"
            :redundant-with="$title"
            :eager="$eager"
            class="media-main"
        />
    </figure>
@endif
