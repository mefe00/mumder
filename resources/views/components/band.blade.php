{{--
    A strip with a heading, a line of text and, optionally, actions: the public benefit strip and the membership band.
    No paper, pin or shadowed box; only a surface colour, so it sits between full sections.

    tone     white (a line above and below), muted, tint (navy-tint) or navy. On navy the text is white and the focus ring white.
    title    heading, an h2 (level="3" … lower it where the page needs).
    text     text under the heading; printed as stored (escaped).
    actions  slot. With actions the strip is a split: title and text on the left, the actions on the right (stacked on mobile).
             Without them the strip is one centred block: a small heading line, then the text.
    id       id of the heading (the section is named by it). Default: "band-" and the slug of the title, the same on every render.
             Two bands with the same title on one page need different ids.
    On navy no button variant has contrast (the buttons are navy); use the strip without actions there.
--}}
@props(['tone' => 'muted', 'title', 'text' => null, 'level' => 2, 'id' => null])

@php
    [$surface, $dark] = match ($tone) {
        'white' => ['border-y border-line bg-white', false],
        'muted' => ['bg-surface-muted', false],
        'tint' => ['bg-navy-tint', false],
        'navy' => ['bg-navy text-white', true],
        default => throw new \InvalidArgumentException("Unknown band tone [{$tone}]."),
    };

    $split = isset($actions) && trim((string) $actions) !== '';
    $heading = 'h'.min(6, max(2, (int) $level));
    $containerClass = $split ? 'flex flex-col gap-6 md:flex-row md:items-center md:justify-between md:gap-12' : 'text-center';
    $headingId = filled($id) ? $id : 'band-'.(\Illuminate\Support\Str::slug($title) ?: 'section');
@endphp

<section
    {{ $attributes->class(['py-10 md:py-12', $surface]) }}
    aria-labelledby="{{ $headingId }}"
    @if ($dark) data-surface="dark" @endif
>
    <x-container :class="$containerClass">
        <div @class(['min-w-0 max-w-3xl', 'mx-auto' => ! $split])>
            <{{ $heading }} id="{{ $headingId }}" @class([
                'break-words',
                'font-serif text-2xl tracking-tight' => $split,
                'font-sans text-sm' => ! $split,
                'text-navy' => $split && ! $dark,
                'text-white' => $split && $dark,
                'text-navy-soft' => ! $split && ! $dark,
                'text-navy-tint' => ! $split && $dark,
            ])>{{ $title }}</{{ $heading }}>

            @if (filled($text))
                <p data-band-text @class(['mt-2', 'text-lg' => $split, 'text-base' => ! $split, 'text-ink' => ! $dark, 'text-navy-tint' => $dark])>{{ $text }}</p>
            @endif
        </div>

        @if ($split)
            <div data-band-actions class="flex shrink-0 flex-wrap items-center gap-4">{{ $actions }}</div>
        @endif
    </x-container>
</section>
