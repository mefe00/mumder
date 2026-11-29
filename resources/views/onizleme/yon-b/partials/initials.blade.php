{{-- Initials of a person without a photo, on the muted surface. Titles such as "Av." or "Dr." are skipped. --}}
@php
    $words = collect(preg_split('/\s+/u', trim($name)))
        ->filter(fn ($word) => $word !== '' && ! str_ends_with($word, '.'))
        ->values();

    $initials = mb_strtoupper(
        $words->count() > 1
            ? mb_substr($words->first(), 0, 1).mb_substr($words->last(), 0, 1)
            : mb_substr((string) $words->first(), 0, 1),
    );
@endphp
<div data-initials aria-hidden="true" class="{{ $class }} flex items-center justify-center {{ $bg ?? 'bg-surface-muted' }} font-serif font-semibold text-navy">{{ $initials }}</div>
