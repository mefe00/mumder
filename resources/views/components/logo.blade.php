{{--
    The only place where the MÜMDER logo is printed.

    tone="dark"  : dark logo for light backgrounds (navy and grey, public/images/marka/mumder-yatay.svg)
    tone="light" : white logo for dark backgrounds (public/images/marka/mumder-yatay-beyaz.svg)

    A logo uploaded in the panel wins: tone="dark" uses logo_path, tone="light" uses logo_light_path. The dark logo is never
    shown on a dark surface; when no light logo is uploaded the white official logo is printed instead. The official files are
    the horizontal logo of the logo set, the viewBox cut tight to the artwork (144.6 x 45.8, ratio 3.16). The image is sized by
    its height, so width and height are written for the ratio only (no layout shift while it loads). Extra classes go on the link.

    size="md" (default): the drawer, 44 px high.
    size="lg": the header, 44 px on a phone (36 px below 368 px and 32 px below 336 px so the logo, "Menü" and "Destek Ol" fit 320 px),
               48 px from 768 px, 40 px from 1024 px (the menu needs the room: at 1024 px the items overflow with a taller logo), 56 px from 1280 px.
    size="xl": the footer, 56 px, 64 px from 768 px.
--}}
@props(['tone' => 'dark', 'size' => 'md'])

@php
    $settings = app(\App\Settings\GeneralSettings::class);
    $uploaded = $tone === 'light' ? $settings->logo_light_path : $settings->logo_path;

    $src = filled($uploaded)
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($uploaded)
        : asset($tone === 'light' ? 'images/marka/mumder-yatay-beyaz.svg' : 'images/marka/mumder-yatay.svg');

    $height = match ($size) {
        'lg' => 'h-11 max-xs:h-9 max-2xs:h-8 md:h-12 lg:h-10 xl:h-14',
        'xl' => 'h-14 md:h-16',
        default => 'h-11',
    };
@endphp

<a href="/" aria-label="MÜMDER ana sayfa" {{ $attributes->class(['inline-flex min-h-11 items-center rounded-sm']) }}>
    <img src="{{ $src }}" alt="MÜMDER" width="145" height="46" class="{{ $height }} w-auto object-contain">
</a>
