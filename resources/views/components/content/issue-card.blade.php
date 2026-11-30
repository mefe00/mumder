{{--
    One issue of the bulletin: the cover (shown whole: blurred copy behind, object-contain; 3:4 like a printed page), the date, the
    title and "PDF'i aç". The whole card is clickable through the one link, which opens the PDF in a new tab; the "PDF" chip on the
    cover and the words in the link's hidden text say what it opens. Without a cover the card is typographic: a navy page with the
    month and year in serif. Without a PDF there is no link.

    newsletter  Newsletter model (title, issue_date, cover_alt, coverUrl(), coverSrcset(), pdfUrl()).
    level       heading level of the title (default 2: the page's list).
--}}
@props(['newsletter', 'level' => 2])

@php
    $heading = 'h'.min(6, max(2, (int) $level));
    $pdf = $newsletter->pdfUrl();
    $hasCover = filled($newsletter->coverUrl());
    $issued = $newsletter->issue_date;
@endphp

<article data-issue-card class="group relative flex h-full flex-col overflow-hidden rounded-lg bg-white shadow-card ring-1 ring-line-cool lift">
    <div @class(['relative aspect-3/4', 'media-frame' => $hasCover, 'ground-deep flex flex-col justify-end p-6 text-white' => ! $hasCover])>
        @if ($hasCover)
            <x-image :src="$newsletter->coverUrl()" :srcset="$newsletter->coverSrcset()" alt="" aria-hidden="true" data-media-blur class="media-blur" />
            <x-image
                :src="$newsletter->coverUrl()"
                :srcset="$newsletter->coverSrcset()"
                sizes="(min-width: 64rem) 17rem, (min-width: 40rem) 30vw, 100vw"
                :alt="(string) $newsletter->cover_alt"
                :redundant-with="$newsletter->title"
                class="media-main transition-transform duration-200 motion-safe:group-hover:scale-103"
            />
        @else
            <span aria-hidden="true" class="title-bar bg-gold-light!"></span>
            <p aria-hidden="true" class="mt-4 font-serif text-3xl font-semibold text-white">{{ $issued->translatedFormat('F') }}</p>
            <p aria-hidden="true" class="font-serif text-2xl text-gold-light">{{ $issued->format('Y') }}</p>
        @endif

        @if ($pdf !== null)
            <x-content.badge tone="white" class="absolute top-3 left-3">PDF</x-content.badge>
        @endif
    </div>

    <div class="flex flex-1 flex-col p-5">
        <p><time datetime="{{ $issued->toDateString() }}" class="text-sm font-semibold text-gold-deep">{{ $issued->translatedFormat('j F Y') }}</time></p>
        <{{ $heading }} class="mt-1 font-serif text-xl font-semibold break-words text-navy">{{ $newsletter->title }}</{{ $heading }}>

        @if ($pdf !== null)
            <p class="mt-auto pt-4">
                <a href="{{ $pdf }}" target="_blank" rel="noopener noreferrer" class="stretch inline-flex min-h-11 items-center gap-2 text-base font-semibold text-navy group-hover:text-gold-deep">
                    <span class="link-grow">PDF'i aç</span>
                    <x-icon name="external" class="size-5" />
                    <span class="sr-only">: {{ $newsletter->title }}, PDF dosyası, yeni sekmede açılır</span>
                </a>
            </p>
        @endif
    </div>
</article>
