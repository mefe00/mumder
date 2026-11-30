{{--
    A strip with a heading, a line of text and, optionally, actions: the public benefit strip and the membership band.
    No paper, pin or shadowed box; only a surface colour, so it sits between full sections.

    tone     white (a line above and below), muted, tint (navy-tint), navy or navy-dark. On navy and navy-dark the text is white
             and the focus ring white. The membership band is navy-dark so the navy footer under it stays a separate block.
    title    heading, an h2 (level="3" … lower it where the page needs).
    text     text under the heading; printed as stored (escaped).
    actions  slot. With actions the strip is a split: title and text on the left, the actions on the right (stacked on mobile).
             Without them the strip is one centred block: a serif heading (xl), then the text (lg).
    id       id of the heading (the section is named by it). Default: "band-" and the slug of the title, the same on every render.
             Two bands with the same title on one page need different ids.
    On navy and navy-dark use <x-button variant="light"> (white fill) for the action: the navy variants have no contrast there.
--}}
@props(['tone' => 'muted', 'title', 'text' => null, 'level' => 2, 'id' => null])

@php
    [$surface, $dark] = match ($tone) {
        'white' => ['border-y border-line bg-white', false],
        'muted' => ['bg-surface-muted', false],
        'tint' => ['bg-navy-tint', false],
        'navy' => ['bg-navy text-white', true],
        'navy-dark' => ['bg-navy-dark text-white', true],
        default => throw new \InvalidArgumentException("Unknown band tone [{$tone}]."),
    };

    $split = isset($actions) && trim((string) $actions) !== '';
    $heading = 'h'.min(6, max(2, (int) $level));
    $containerClass = $split ? 'flex flex-col gap-8 md:flex-row md:items-center md:justify-between md:gap-12' : 'text-center';
    $headingId = filled($id) ? $id : 'band-'.(\Illuminate\Support\Str::slug($title) ?: 'section');
@endphp

<section
    {{ $attributes->class(['py-14 md:py-20', $surface]) }}
    aria-labelledby="{{ $headingId }}"
    @if ($dark) data-surface="dark" @endif
>
    <x-container :class="$containerClass">
        <div @class(['min-w-0 max-w-3xl', 'mx-auto' => ! $split])>
            <{{ $heading }} id="{{ $headingId }}" @class([
                'break-words',
                'font-serif tracking-tight' => true,
                'text-3xl' => $split,
                'text-xl' => ! $split,
                'text-navy' => ! $dark,
                'text-white' => $dark,
            ])>{{ $title }}</{{ $heading }}>

            @if (filled($text))
                <p data-band-text @class(['text-lg', 'mt-3' => $split, 'mt-4' => ! $split, 'text-ink' => ! $dark, 'text-white' => $dark])>{{ $text }}</p>
            @endif
        </div>

        @if ($split)
            <div data-band-actions class="flex shrink-0 flex-wrap items-center gap-4">{{ $actions }}</div>
        @endif
    </x-container>
</section>
