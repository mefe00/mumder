{{--
    An upcoming event as a big horizontal card: a navy date block (the day in serif, the month, the year), the title, the time and
    the place, and the cover (shown whole: blurred copy behind, object-contain) on the right from 768 px, above the text on a phone.
    The whole card is clickable through one link on the title (stretch). Without a cover the card is text only.

    event  Event model (title, starts_at, ends_at, location, coverUrl(), coverSrcset(), url()).
    level  heading level of the title (default 3).
    The time is printed only when the event has one (a start at midnight is a whole-day event).
--}}
@props(['event', 'level' => 3])

@php
    $heading = 'h'.min(6, max(2, (int) $level));
    $start = $event->starts_at->timezone('Europe/Istanbul');
    $end = $event->ends_at?->timezone('Europe/Istanbul');
    $ongoing = $start->isPast() && ! $event->hasEnded();
    $hasTime = $start->format('H:i') !== '00:00';
    $span = $end !== null && ! $end->isSameDay($start);
    $hasCover = filled($event->coverUrl());
    // A poster stays whole over a navy-tinted blurred copy; a photo fills the frame (see <x-card poster>).
    // coverPoster(): null = unknown (or no cover), shown whole like a poster but without the navy tint.
    $poster = $event->coverPoster();
    $isPoster = $poster === true;
    $isPhoto = $poster === false;
    $mainClass = \Illuminate\Support\Arr::toCssClasses(['media-main transition-transform duration-200 motion-safe:group-hover:scale-103', 'object-cover' => $isPhoto]);
@endphp

<article data-event-card @class(['group relative flex h-full flex-col overflow-hidden rounded-xl bg-white shadow-card ring-1 ring-line-cool lift md:flex-row'])>
    @if ($hasCover)
        <div @class(['media-frame md:order-last md:aspect-auto md:w-2/5 md:shrink-0 lg:w-1/3', 'media-poster aspect-4/3' => $isPoster, 'aspect-16/10' => ! $isPoster])>
            @unless ($isPhoto)
                <x-image :src="$event->coverUrl()" :srcset="$event->coverSrcset()" alt="" aria-hidden="true" data-media-blur class="media-blur" />
            @endunless
            <x-image
                :src="$event->coverUrl()"
                :srcset="$event->coverSrcset()"
                sizes="(min-width: 64rem) 25rem, (min-width: 48rem) 40vw, 100vw"
                :alt="(string) $event->cover_alt"
                :redundant-with="$event->title"
                :class="$mainClass"
            />
        </div>
    @endif

    <div class="flex min-w-0 flex-1 flex-col gap-5 p-6 sm:flex-row sm:items-start md:p-8">
        <time datetime="{{ $start->toDateString() }}" class="flex size-28 shrink-0 flex-col items-center justify-center rounded-lg bg-navy text-center text-white shadow-card md:size-32">
            <span class="font-serif text-day font-semibold">{{ $start->format('j') }}</span>
            <span class="mt-1 text-base font-semibold text-gold-light">{{ $start->translatedFormat('F') }}</span>
            <span class="text-sm text-navy-line">{{ $start->format('Y') }}</span>
        </time>

        <div class="min-w-0 flex-1">
            @if ($ongoing)
                <p><x-content.badge tone="gold">Devam ediyor</x-content.badge></p>
            @endif

            <{{ $heading }} @class(['font-serif text-xl font-semibold break-words text-navy md:text-2xl', 'mt-3' => $ongoing])>
                <a href="{{ $event->url() }}" class="stretch underline decoration-transparent decoration-2 underline-offset-4 transition-colors duration-200 group-hover:decoration-current">{{ $event->title }}</a>
            </{{ $heading }}>

            <dl class="mt-4 grid gap-x-6 gap-y-3 text-base sm:grid-cols-2">
                @if ($hasTime || $span)
                    <div>
                        <dt class="text-sm font-semibold text-gold-deep">{{ $span ? 'Tarih' : 'Saat' }}</dt>
                        <dd class="text-ink">
                            @if ($span)
                                {{ $start->translatedFormat('j F') }} – {{ $end->translatedFormat('j F') }}
                            @else
                                {{ $start->format('H:i') }}@if ($end !== null) – {{ $end->format('H:i') }}@endif
                            @endif
                        </dd>
                    </div>
                @endif
                @if (filled($event->location))
                    <div class="min-w-0">
                        <dt class="text-sm font-semibold text-gold-deep">Yer</dt>
                        <dd class="break-words text-ink">{{ $event->location }}</dd>
                    </div>
                @endif
            </dl>

            <p class="mt-5 inline-flex items-center gap-2 text-base font-semibold text-navy group-hover:text-gold-deep" aria-hidden="true">
                <span>Ayrıntılar</span>
                <x-icon name="arrow-right" class="nudge size-5" />
            </p>
        </div>
    </div>
</article>
