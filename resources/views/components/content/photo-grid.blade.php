{{--
    A photo mosaic with a lightbox: the bento tiles of the home page's "Fotoğraflarla MÜMDER" (a big tile, a tall one, a wide one,
    four small ones, repeating every seven photos; the picture fills its tile), and a viewer that opens on a click (resources/js/components/lightbox.js).

    The viewer is a modal <dialog>: the browser traps the focus inside it and gives it back to the tile when it closes. Esc closes
    it; Left and Right arrow keys, Home and End move between the photos, and so do the arrow buttons (and a swipe on a touch
    screen). The photo is shown whole, never cropped; its alt text and caption are printed under it and the position ("3 / 55")
    is announced politely. Nothing moves: there are no transitions in the viewer (prefers-reduced-motion needs nothing special).

    photos  list of array{url, srcset, alt, caption} (GalleryController::photosOf()).
    title   name of the album; the viewer's accessible name and the alt text of a photo that has none.
    limit   show only this many tiles (the last one says "+N"); the others stay in the viewer. Default: all.
--}}
@props(['photos', 'title', 'limit' => null])

@php
    $photos = array_values($photos);
    $count = count($photos);
    $shown = $limit === null ? $count : min($count, (int) $limit);
    $more = $count - $shown;

    // Seven tiles fill three rows of the four-column mosaic (two columns on a phone).
    $pattern = ['col-span-2 row-span-2', '', 'row-span-2', '', 'col-span-2', '', ''];
    $few = $count < 5;
@endphp

@if ($count > 0)
    <div x-data="lightbox" data-photo-grid {{ $attributes }}>
        <ul role="list" class="rows-bento grid grid-flow-dense grid-cols-2 gap-3 md:grid-cols-4 md:gap-4">
            @foreach ($photos as $photo)
                @php
                    $hidden = $loop->index >= $shown;
                    $last = $more > 0 && $loop->index === $shown - 1;
                @endphp
                <li @class([
                    'group relative min-h-0 overflow-hidden rounded-lg bg-navy-dark shadow-card',
                    $few ? 'col-span-2 row-span-2' : $pattern[$loop->index % 7],
                    'hidden' => $hidden,
                ])>
                    <button
                        type="button"
                        data-photo
                        data-index="{{ $loop->index }}"
                        data-src="{{ $photo['url'] }}"
                        data-srcset="{{ $photo['srcset'] }}"
                        data-alt="{{ $photo['alt'] }}"
                        data-caption="{{ $photo['caption'] }}"
                        aria-haspopup="dialog"
                        @click="open"
                        class="block size-full"
                    >
                        <span class="sr-only">Fotoğrafı büyüt: {{ $photo['alt'] }}</span>
                        <x-image
                            :src="$photo['url']"
                            :srcset="$photo['srcset']"
                            :sizes="$loop->first && ! $few ? '(min-width: 48rem) 38rem, 100vw' : '(min-width: 48rem) 19rem, 50vw'"
                            alt=""
                            class="zoom size-full object-cover object-center"
                        />
                        @if ($last)
                            <span class="absolute inset-0 flex items-center justify-center bg-navy-deep/80 font-serif text-2xl font-semibold text-white" aria-hidden="true">+{{ $more + 1 }}</span>
                        @endif
                    </button>
                </li>
            @endforeach
        </ul>

        <dialog
            x-ref="dialog"
            aria-label="{{ $title }}: fotoğraf görüntüleyici"
            data-surface="dark"
            @keydown="onKey"
            @pointerdown="track"
            @click="backdrop"
            @close="closed"
            class="m-0 h-dvh max-h-none w-dvw max-w-none flex-col bg-navy-deep p-0 text-white backdrop:bg-navy-deep open:flex"
        >
            <div class="flex items-center justify-between gap-4 px-4 py-3 md:px-6">
                <p class="text-base font-semibold text-gold-light" x-text="counter"></p>
                <x-button variant="ghost" size="sm" x-ref="close" @click="close">
                    <x-icon name="close" />
                    Kapat
                </x-button>
            </div>

            <div data-dismiss @pointerdown="swipeStart" @pointerup="swipeEnd" class="flex min-h-0 flex-1 touch-pan-y items-center justify-center px-4 md:px-6">
                <img x-ref="image" alt="" class="max-h-full max-w-full rounded-md object-contain">
            </div>

            <div class="flex items-center gap-3 px-4 py-4 md:gap-6 md:px-6">
                <x-button variant="ghost" size="sm" aria-label="Önceki fotoğraf" @click="previous" class="shrink-0">
                    <x-icon name="arrow-left" />
                </x-button>
                <p class="min-h-12 min-w-0 flex-1 text-center text-base text-white" x-text="caption"></p>
                <x-button variant="ghost" size="sm" aria-label="Sonraki fotoğraf" @click="next" class="shrink-0">
                    <x-icon name="arrow-right" />
                </x-button>
            </div>

            <p class="sr-only" role="status" aria-live="polite" x-text="announcement"></p>
        </dialog>
    </div>
@endif
