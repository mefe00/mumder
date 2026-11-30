{{--
    News list with a strong top story (Efe's directive of 2026-11-30): the first post is the big feature card, the next
    three are cards of the one card type in a grid below it.

    From 1024 px: the feature card is one row (picture 16:10 at 7/12, the 3xl title and excerpt beside it), then three
    cards in a row with 3:2 pictures and xl titles. Tablet: feature on top, the cards two by two.
    Mobile: one column. With fewer posts the grid just gets shorter; a post without a picture turns into the typographic
    card (the exception). With one post the feature card is all there is.

    posts   Post models, already filtered and ordered by the caller (published, newest first). Only the first four are used.
    level   heading level of the card titles (default 3).
    eager   true when the feature picture is above the fold.

    The excerpt, the news address and the picture URLs come from the model (excerptText(), url(), coverUrl(), coverSrcset()).
--}}
@props(['posts', 'level' => 3, 'eager' => false])

@php
    $posts = collect($posts)->take(4)->values();

    $feature = $posts->first();
    $list = $posts->slice(1);
@endphp

@if ($feature)
    <div data-news-layout {{ $attributes->class('grid gap-10 lg:gap-12') }}>
        <div data-news-feature>
            <x-card
                variant="feature"
                :href="$feature->url()"
                :title="$feature->title"
                :date="$feature->published_at"
                :excerpt="$feature->excerptText()"
                :image-src="$feature->coverUrl('1440')"
                :image-srcset="$feature->coverSrcset()"
                :image-alt="(string) $feature->cover_alt"
                :eager="$eager"
                :level="$level"
            />
        </div>

        @if ($list->isNotEmpty())
            <ul data-news-list role="list" class="grid gap-x-8 gap-y-10 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($list as $post)
                    <li class="min-w-0">
                        <x-card
                            :href="$post->url()"
                            :title="$post->title"
                            :date="$post->published_at"
                            :excerpt="$post->excerptText(120)"
                            :image-src="$post->coverUrl('960')"
                            :image-srcset="$post->coverSrcset()"
                            :image-alt="(string) $post->cover_alt"
                            :level="$level"
                        />
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endif
