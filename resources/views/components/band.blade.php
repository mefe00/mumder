{{--
    A strip with a heading, a line of text and, optionally, actions: the public benefit strip and the membership band.
    Only a surface colour (or a photograph under a navy shade), so it sits between full sections.

    tone     white (a line above and below), sand, sky, paper, navy or navy-dark (older names muted = sand, tint = sky). On navy and
             navy-dark the text is white and the focus ring light gold. The membership band is navy-dark.
    title    heading, an h2 (level="3" … lower it where the page needs).
    text     text under the heading; printed as stored (escaped).
    actions  slot. With actions the strip is a split: title and text on the left, the actions on the right (stacked on mobile).
             Without them the strip is one centred block: a serif heading (xl), then the text (lg).
    inline   true: a quiet strip, a small gold heading beside one line of text (the public benefit strip). No actions.
    image-src, image-srcset  a photograph behind the band (navy-dark tone), under a navy shade that is at least 90 % on the text side.
    sheet    true: rounded top corners that slide 2 rem over the band before (see <x-section>).
    id       id of the heading (the section is named by it). Default: "band-" and the slug of the title, the same on every render.
             Two bands with the same title on one page need different ids.
    On navy and navy-dark use <x-button variant="gold"> or "light" for the action and "ghost" for a second one: the navy variants have no contrast there.
--}}
@props(['tone' => 'sand', 'title', 'text' => null, 'level' => 2, 'id' => null, 'inline' => false, 'imageSrc' => null, 'imageSrcset' => null, 'sheet' => false])

@php
    [$surface, $dark] = match ($tone) {
        'white' => ['border-y border-line bg-white', false],
        'sand', 'muted' => ['bg-sand', false],
        'sky', 'tint' => ['bg-sky', false],
        'paper' => ['bg-paper', false],
        'navy' => ['bg-navy text-white', true],
        'navy-dark' => ['bg-navy-dark text-white', true],
        default => throw new \InvalidArgumentException("Unknown band tone [{$tone}]."),
    };

    $split = isset($actions) && trim((string) $actions) !== '';
    $heading = 'h'.min(6, max(2, (int) $level));
    $containerClass = match (true) {
        $inline => 'flex flex-col gap-2 md:flex-row md:items-baseline md:gap-8',
        $split => 'flex flex-col gap-8 md:flex-row md:items-center md:justify-between md:gap-12',
        default => 'text-center',
    };
    $headingId = filled($id) ? $id : 'band-'.(\Illuminate\Support\Str::slug($title) ?: 'section');
    $hasImage = filled($imageSrc);
@endphp

<section
    {{ $attributes->class([$inline ? 'py-8 md:py-10' : 'py-14 md:py-20', 'relative isolate overflow-hidden' => $hasImage, 'sheet' => $sheet, $surface]) }}
    aria-labelledby="{{ $headingId }}"
    @if ($dark) data-surface="dark" @endif
>
    @if ($hasImage)
        <x-image :src="$imageSrc" :srcset="$imageSrcset" sizes="100vw" alt="" class="absolute inset-0 -z-20 size-full object-cover object-center" />
        <div aria-hidden="true" class="shade-band absolute inset-0 -z-10"></div>
    @endif

    <x-container :class="$containerClass">
        <div @class(['min-w-0', 'max-w-3xl' => ! $inline, 'mx-auto' => ! $split && ! $inline])>
            @if (! $inline)
                <span aria-hidden="true" @class(['title-bar', 'mx-auto' => ! $split])></span>
            @endif
            <{{ $heading }} id="{{ $headingId }}" @class([
                'break-words',
                'font-serif' => ! $inline,
                'mt-4' => ! $inline,
                'text-3xl' => $split,
                'text-xl' => ! $split && ! $inline,
                'shrink-0 font-sans text-base font-semibold' => $inline,
                'text-navy' => ! $dark && ! $inline,
                'text-gold-deep' => ! $dark && $inline,
                'text-white' => $dark,
            ])>{{ $title }}</{{ $heading }}>

            @if (filled($text) && ! $inline)
                <p data-band-text @class(['text-lg', 'mt-3' => $split, 'mt-4' => ! $split, 'text-ink' => ! $dark, 'text-white' => $dark])>{{ $text }}</p>
            @endif
        </div>

        @if ($inline && filled($text))
            <p data-band-text class="max-w-4xl text-base text-ink-muted">{{ $text }}</p>
        @endif

        @if ($split)
            <div data-band-actions class="flex shrink-0 flex-wrap items-center gap-3">{{ $actions }}</div>
        @endif
    </x-container>
</section>
