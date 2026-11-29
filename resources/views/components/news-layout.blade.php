{{--
    News list in magazine layout (character directive 3): the first post is the large feature card, the next
    three are small horizontal cards.

    From 1024 px: feature 7/12 on the left, the three compact cards stacked on the right (5/12), stretched to the
    height of the feature and parted by hairlines. Tablet: feature on top, compact cards in two columns. Mobile: one column.
    With one post the feature card stays at most 768 px wide (a full-width 3:2 picture would be huge); with two or three the list simply gets shorter.

    posts   Post models, already filtered and ordered by the caller (published, newest first). Only the first four are used.
    level   heading level of the card titles (default 3).
    eager   true when the feature picture is above the fold.

    The news page address is /medya/haberler/{slug}; picture URLs come from the model (coverUrl(), coverSrcset()).
--}}
@props(['posts', 'level' => 3, 'eager' => false])

@php
    $posts = collect($posts)->take(4)->values();

    // The excerpt as written, otherwise the start of the text.
    $excerptOf = fn ($post) => filled($post->excerpt)
        ? $post->excerpt
        : \Illuminate\Support\Str::limit(trim(html_entity_decode(strip_tags((string) $post->body))), 200);

    $feature = $posts->first();
    $list = $posts->slice(1);
@endphp

@if ($feature)
    <div data-news-layout {{ $attributes->class('grid gap-8 lg:grid-cols-12 lg:gap-10') }}>
        <div data-news-feature @class(['lg:col-span-7' => $list->isNotEmpty(), 'max-w-3xl lg:col-span-12' => $list->isEmpty()])>
            <x-card
                variant="feature"
                :href="'/medya/haberler/'.$feature->slug"
                :title="$feature->title"
                :date="$feature->published_at"
                :excerpt="$excerptOf($feature)"
                :image-src="$feature->coverUrl('960')"
                :image-srcset="$feature->coverSrcset()"
                :image-alt="(string) $feature->cover_alt"
                :eager="$eager"
                :level="$level"
            />
        </div>

        @if ($list->isNotEmpty())
            <ul data-news-list role="list" class="grid gap-6 md:grid-cols-2 lg:col-span-5 lg:flex lg:flex-col lg:gap-0">
                @foreach ($list as $post)
                    <li class="min-w-0 md:last:odd:col-span-2 lg:flex-1 lg:border-t lg:border-line lg:py-6 lg:first:border-t-0 lg:first:pt-0 lg:last:pb-0">
                        <x-card
                            variant="compact"
                            :href="'/medya/haberler/'.$post->slug"
                            :title="$post->title"
                            :date="$post->published_at"
                            :image-src="$post->coverUrl('480')"
                            :image-alt="(string) $post->cover_alt"
                            :level="$level"
                        />
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endif
