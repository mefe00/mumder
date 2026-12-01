{{--
    News list with a strong top story (Efe's directive of 2026-11-30): the first post is the big feature card, the next
    three are cards of the one card type in a grid below it.

    The feature card is one row (picture 3/5, title and excerpt beside it) once its own box is 42 rem wide, stacked below that
    (a container query, so it also works in the 8/12 column of the home page). Under it the cards in a grid: three in a row
    from 1024 px (columns="3") or two (columns="2", for a narrow column); two on a tablet; one column on mobile.
    With fewer posts the grid just gets shorter; a post without a picture turns into the typographic card (the exception).
    With one post the feature card is all there is.

    posts   Post models, already filtered and ordered by the caller (published, newest first). Only the first `limit` are used.
    limit   how many posts to print, the feature card included (default 4: the feature card and three cards).
    columns 3 (default) or 2: columns of the card grid from 1024 px.
    level   heading level of the card titles (default 3).
    eager   true when the feature picture is above the fold.

    The excerpt, the news address and the picture URLs come from the model (excerptText(), url(), coverUrl(), coverSrcset()).
--}}
@props(['posts', 'level' => 3, 'eager' => false, 'limit' => 4, 'columns' => 3])

@php
    $posts = collect($posts)->take((int) $limit)->values();
    $gridClass = (int) $columns === 2 ? 'md:grid-cols-2' : 'md:grid-cols-2 lg:grid-cols-3';

    $feature = $posts->first();
    $list = $posts->slice(1);
@endphp

@if ($feature)
    <div data-news-layout {{ $attributes->class('grid gap-6 lg:gap-8') }}>
        <div data-news-feature class="@container">
            <x-card
                variant="feature"
                :href="$feature->url()"
                :title="$feature->title"
                :date="$feature->published_at"
                :excerpt="$feature->excerptText()"
                :image-src="$feature->coverUrl('1440')"
                :image-srcset="$feature->coverSrcset()"
                :image-alt="(string) $feature->cover_alt"
                :poster="filled($feature->coverUrl()) ? $feature->coverIsPoster() : null"
                :eager="$eager"
                :level="$level"
            />
        </div>

        @if ($list->isNotEmpty())
            <ul data-news-list role="list" @class(['grid gap-6 lg:gap-8', $gridClass])>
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
                            :poster="filled($post->coverUrl()) ? $post->coverIsPoster() : null"
                            :level="$level"
                        />
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endif
