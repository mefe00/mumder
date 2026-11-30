{{--
    The only place where the MÜMDER logo is printed.

    tone="dark"  : dark logo for light backgrounds (navy text)
    tone="light" : light logo for dark backgrounds (white text)

    Uploaded logos replace the text logo: tone="dark" uses logo_path, tone="light" uses logo_light_path. The dark logo is
    never shown on a dark surface; when no light logo is uploaded the white text logo is printed instead.
    The image has a fixed height (height="40" = h-10) so the page does not jump while it loads. Extra classes go on the link.

    size="md" (default): footer and drawer, text logo xl, image h-10.
    size="lg": the header, text logo xl on a phone and 2xl from 768 px (34 px), image h-10 and h-14 from 768 px.
--}}
@props(['tone' => 'dark', 'size' => 'md'])

@php
    $settings = app(\App\Settings\GeneralSettings::class);
    $logoPath = $tone === 'light' ? $settings->logo_light_path : $settings->logo_path;
@endphp

<a href="/" aria-label="MÜMDER ana sayfa" {{ $attributes->class(['inline-flex items-center rounded-sm']) }}>
    @if (filled($logoPath))
        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($logoPath) }}" alt="MÜMDER" height="{{ $size === 'lg' ? 56 : 40 }}" @class(['w-auto', 'h-10' => $size !== 'lg', 'h-10 md:h-14' => $size === 'lg'])>
    @else
        <span @class([
            'font-serif font-semibold',
            'text-xl' => $size !== 'lg',
            'text-xl md:text-2xl' => $size === 'lg',
            'text-navy' => $tone !== 'light',
            'text-white' => $tone === 'light',
        ])>MÜMDER</span>
    @endif
</a>
