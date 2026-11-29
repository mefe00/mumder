{{--
    The only place where the MÜMDER logo is printed.

    tone="dark"  : dark logo for light backgrounds (navy text)
    tone="light" : light logo for dark backgrounds (white text)

    An uploaded logo (GeneralSettings::logo_path) replaces the text logo. Extra classes go on the link.
--}}
@props(['tone' => 'dark'])

@php
    $logoPath = app(\App\Settings\GeneralSettings::class)->logo_path;
@endphp

<a href="/" aria-label="MÜMDER ana sayfa" {{ $attributes->class(['inline-flex items-center rounded-sm']) }}>
    @if (filled($logoPath))
        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($logoPath) }}" alt="MÜMDER" class="h-10 w-auto">
    @else
        <span @class([
            'font-serif text-xl font-semibold',
            'text-navy' => $tone !== 'light',
            'text-white' => $tone === 'light',
        ])>MÜMDER</span>
    @endif
</a>
