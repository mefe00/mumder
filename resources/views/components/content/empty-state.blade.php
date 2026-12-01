{{--
    A list with nothing in it: a short heading, a sentence and where to go next (buttons or links in the slot). A soft sky
    (or sand) panel with the gold bar, never a bare line of text.

    title  heading (an h2; level="3" lowers it).
    text   one or two sentences, printed as given (escaped).
    tone   sky (default) or sand.
    slot   the way on: <x-button> elements.
--}}
@props(['title', 'text' => null, 'level' => 2, 'tone' => 'sky'])

@php
    $heading = 'h'.min(6, max(2, (int) $level));
@endphp

<div data-empty-state {{ $attributes->class(['rounded-xl p-8 md:p-12', 'bg-sky' => $tone === 'sky', 'bg-sand' => $tone === 'sand']) }}>
    <span aria-hidden="true" class="title-bar"></span>
    <{{ $heading }} class="mt-4 font-serif text-2xl text-navy">{{ $title }}</{{ $heading }}>

    @if (filled($text))
        <p class="mt-3 max-w-prose text-lg text-ink-muted">{{ $text }}</p>
    @endif

    @if (trim((string) $slot) !== '')
        <div class="mt-6 flex flex-wrap gap-3">{{ $slot }}</div>
    @endif
</div>
