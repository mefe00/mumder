{{-- Visible "Yer tutucu" note above a section whose content is not in the database yet. --}}
@php($tone ??= 'light')

<p @class([
    'mb-6 inline-block rounded-sm border border-current px-2 text-sm font-medium',
    'text-navy-tint' => $tone === 'dark',
    'text-ink-muted' => $tone !== 'dark',
])>Yer tutucu</p>
