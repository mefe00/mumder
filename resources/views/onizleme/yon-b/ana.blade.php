@extends('onizleme.yon-b.layout')

@section('title', 'Ana Sayfa')

@section('content')
    @php
        $sliderPosts = $content->sliderPosts();
        $latestPosts = $content->latestPosts(4);
        $stats = $content->stats();
        $services = $content->services();
        $president = $content->president();

        // Excerpt as written, otherwise the start of the text.
        $excerptOf = fn ($post) => filled($post->excerpt)
            ? $post->excerpt
            : \Illuminate\Support\Str::limit(trim(html_entity_decode(strip_tags((string) $post->body))), 200);

        $dateOf = fn ($post) => $post->published_at?->timezone('Europe/Istanbul');
    @endphp

    <h1 class="sr-only">MÜMDER: Marmara Üniversitesi Mezunları Derneği</h1>

    {{-- 1. News slider: image left, tinted text panel right --}}
    <section data-section="slider" x-data="bSlider" x-bind="region" aria-roledescription="carousel" aria-label="Öne çıkan haberler" class="bg-white pb-4 pt-8 md:pt-12">
        <div class="mx-auto max-w-site px-4 md:px-6">
            <div :aria-live="liveMode" aria-live="off">
                @forelse ($sliderPosts as $post)
                    @php($date = $dateOf($post))
                    <article data-slide role="group" aria-roledescription="slide" aria-label="{{ $loop->iteration }} / {{ $loop->count }}" @if (! $loop->first) hidden @endif class="relative grid gap-0 overflow-hidden rounded-sm lg:grid-cols-12">
                        @if ($post->coverUrl('1440'))
                            <div class="aspect-3/2 bg-navy-tint lg:col-span-7">
                                <img
                                    src="{{ $post->coverUrl('1440') }}"
                                    @if ($post->coverSrcset()) srcset="{{ $post->coverSrcset() }}" sizes="(min-width: 64rem) 44rem, 100vw" @endif
                                    alt="{{ $post->cover_alt }}"
                                    loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                                    @if ($loop->first) fetchpriority="high" @endif
                                    decoding="async"
                                    class="size-full object-cover"
                                >
                            </div>
                        @endif

                        {{-- Without a cover there is no image column: the text panel spans the full width. --}}
                        <div @class([
                            'flex flex-col justify-center bg-navy-tint p-6 md:p-8 lg:p-10',
                            'lg:col-span-5' => $post->coverUrl('1440'),
                            'lg:col-span-12' => ! $post->coverUrl('1440'),
                        ])>
                            @if ($date)
                                <p class="text-sm text-navy-soft"><time datetime="{{ $date->toDateString() }}">{{ $date->translatedFormat('j F Y') }}</time></p>
                            @endif
                            <h2 class="mt-2 line-clamp-4 font-serif text-2xl font-semibold text-navy">
                                <a href="/medya/haberler/{{ $post->slug }}" class="after:absolute after:inset-0 hover:underline">{{ $post->title }}</a>
                            </h2>
                            <p class="mt-4 line-clamp-3 text-base text-ink">{{ $excerptOf($post) }}</p>
                            <span aria-hidden="true" class="mt-6 inline-flex items-center gap-1 text-base font-medium text-navy">
                                Haberi oku
                                <svg focusable="false" viewBox="0 0 16 16" class="size-4"><path d="M3 8h10M9 4l4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </span>
                        </div>
                    </article>
                @empty
                    <div class="rounded-sm bg-navy-tint p-8">
                        <h2 class="font-serif text-2xl font-semibold text-navy">Henüz yayımlanmış haber yok.</h2>
                    </div>
                @endforelse
            </div>

            @if ($sliderPosts->count() > 1)
                {{-- Controls sit under the text panel. --}}
                <div class="mt-4 grid lg:grid-cols-12">
                    <div class="flex items-center gap-2 lg:col-span-5 lg:col-start-8 lg:px-10">
                        <button type="button" aria-label="Önceki haber" @click="prev" class="inline-flex size-11 items-center justify-center rounded-sm border border-navy text-navy transition-colors duration-150 hover:bg-navy hover:text-white">
                            <svg aria-hidden="true" focusable="false" viewBox="0 0 16 16" class="size-5"><path d="M10 3L5 8l5 5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                        <p data-counter x-text="counter" class="min-w-14 text-center text-sm tabular-nums text-ink">1 / {{ $sliderPosts->count() }}</p>
                        <button type="button" aria-label="Sonraki haber" @click="next" class="inline-flex size-11 items-center justify-center rounded-sm border border-navy text-navy transition-colors duration-150 hover:bg-navy hover:text-white">
                            <svg aria-hidden="true" focusable="false" viewBox="0 0 16 16" class="size-5"><path d="M6 3l5 5-5 5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                        <button type="button" x-show="canAutoplay" :aria-label="toggleLabel" aria-label="Otomatik geçişi durdur" @click="toggle" class="inline-flex size-11 items-center justify-center rounded-sm border border-navy text-navy transition-colors duration-150 hover:bg-navy hover:text-white">
                            <svg x-show="playing" aria-hidden="true" focusable="false" viewBox="0 0 16 16" class="size-5"><path d="M5 3v10M11 3v10" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                            <svg x-show="stopped" x-cloak aria-hidden="true" focusable="false" viewBox="0 0 16 16" class="size-5"><path d="M5 3l8 5-8 5z" fill="currentColor"/></svg>
                        </button>
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- 2. Stats: label and title on the left, four figures separated by vertical lines --}}
    <section data-section="stats" aria-labelledby="sayilar-baslik" class="bg-white py-12 md:py-16">
        <div class="mx-auto max-w-site px-4 md:px-6">
            @if (collect($stats)->contains('placeholder', true))
                @include('onizleme.yon-b.partials.placeholder')
            @endif
            <div class="grid gap-8 lg:grid-cols-12 lg:items-center">
                <div class="lg:col-span-4">
                    <div class="mb-3 h-px w-6 bg-navy-soft"></div>
                    <p class="text-sm font-medium text-navy-soft">Rakamlar</p>
                    <h2 id="sayilar-baslik" class="mt-1 font-serif text-2xl font-semibold text-navy">Sayılarla MÜMDER</h2>
                </div>
                <dl class="grid grid-cols-2 gap-x-6 lg:col-span-8 lg:grid-cols-4 lg:gap-x-0">
                    @foreach ($stats as $stat)
                        {{-- Vertical hairlines on desktop; on mobile the second row is separated by a horizontal one. --}}
                        <div @class([
                            'flex flex-col-reverse gap-1',
                            'lg:border-l lg:border-line lg:pl-6' => ! $loop->first,
                            'mt-6 border-t border-line pt-6 lg:mt-0 lg:border-t-0 lg:pt-0' => $loop->index >= 2,
                        ])>
                            <dt class="text-sm text-ink-muted">{{ $stat['label'] }}</dt>
                            <dd class="font-serif text-3xl font-semibold text-navy">{{ $stat['value'] }}{{ $stat['suffix'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </div>
    </section>

    {{-- 3. Latest news: four borderless cards on the muted surface --}}
    <section data-section="latest-news" aria-labelledby="haberler-baslik" class="bg-surface-muted py-12 md:py-16">
        <div class="mx-auto max-w-site px-4 md:px-6">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <div class="mb-3 h-px w-6 bg-navy-soft"></div>
                    <p class="text-sm font-medium text-navy-soft">Haberler</p>
                    <h2 id="haberler-baslik" class="mt-1 font-serif text-2xl font-semibold text-navy">Son Haberler</h2>
                </div>
                <a href="/medya/haberler" class="inline-flex min-h-11 items-center gap-1 whitespace-nowrap text-base font-medium text-navy hover:underline">
                    Tüm haberler
                    <svg aria-hidden="true" focusable="false" viewBox="0 0 16 16" class="size-4"><path d="M3 8h10M9 4l4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </a>
            </div>

            <ul class="mt-8 grid gap-8 sm:grid-cols-2 lg:grid-cols-4 lg:gap-6">
                @foreach ($latestPosts as $post)
                    @php($date = $dateOf($post))
                    <li>
                        <article class="group relative flex h-full flex-col has-focus-visible:outline-2 has-focus-visible:outline-offset-4 has-focus-visible:outline-navy">
                            @if ($post->coverUrl('960'))
                                <img
                                    src="{{ $post->coverUrl('960') }}"
                                    @if ($post->coverSrcset()) srcset="{{ $post->coverSrcset() }}" sizes="(min-width: 64rem) 17rem, (min-width: 40rem) 50vw, 100vw" @endif
                                    alt="{{ $post->cover_alt }}"
                                    loading="lazy"
                                    decoding="async"
                                    class="aspect-3/2 w-full rounded-sm object-cover"
                                >
                            @endif
                            <div class="mt-4 flex flex-1 flex-col">
                                @if ($date)
                                    <p class="text-sm text-navy-soft"><time datetime="{{ $date->toDateString() }}">{{ $date->translatedFormat('j F Y') }}</time></p>
                                @endif
                                <h3 class="mt-1 line-clamp-3 font-serif text-lg font-semibold text-navy">
                                    <a href="/medya/haberler/{{ $post->slug }}" class="after:absolute after:inset-0 group-hover:underline focus-visible:outline-none">{{ $post->title }}</a>
                                </h3>
                                <p class="mt-2 line-clamp-3 text-base text-ink">{{ $excerptOf($post) }}</p>
                            </div>
                        </article>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- 4. Services: no cards, a two-column list with hairlines --}}
    <section data-section="services" aria-labelledby="hizmetler-baslik" class="bg-white py-12 md:py-16">
        <div class="mx-auto max-w-site px-4 md:px-6">
            @if (collect($services)->contains('placeholder', true))
                @include('onizleme.yon-b.partials.placeholder')
            @endif
            <div class="mb-3 h-px w-6 bg-navy-soft"></div>
            <p class="text-sm font-medium text-navy-soft">Hizmetler</p>
            <h2 id="hizmetler-baslik" class="mt-1 font-serif text-2xl font-semibold text-navy">Neler Sunuyoruz</h2>

            <ul class="mt-8 grid gap-x-12 md:grid-cols-2">
                @foreach ($services as $service)
                    <li class="relative border-t border-line py-6 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-navy">
                        <h3 class="font-serif text-xl font-semibold text-navy">
                            @if ($service['link'])
                                <a href="{{ $service['link'] }}" class="after:absolute after:inset-0 hover:underline focus-visible:outline-none">{{ $service['title'] }}</a>
                            @else
                                {{ $service['title'] }}
                            @endif
                        </h3>
                        <p class="mt-2 text-base text-ink">{{ $service['description'] }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- 5. Message from the president: centered quote, round photo --}}
    <section data-section="president" aria-labelledby="baskan-baslik" class="bg-surface-muted py-12 md:py-16">
        <div class="mx-auto flex max-w-site flex-col items-center px-4 text-center md:px-6">
            @if ($president['placeholder'])
                @include('onizleme.yon-b.partials.placeholder')
            @endif
            <h2 id="baskan-baslik" class="font-serif text-2xl font-semibold text-navy">Başkan'dan Mesaj</h2>

            <figure class="mt-8 flex max-w-3xl flex-col items-center">
                <blockquote>
                    <p class="font-serif text-xl text-navy">“{{ $president['quote'] }}”</p>
                </blockquote>
                <figcaption class="mt-8 flex flex-col items-center gap-3 sm:flex-row sm:gap-4 sm:text-left">
                    @if ($president['photoUrl'])
                        <img src="{{ $president['photoUrl'] }}" alt="{{ $homepage->president_photo_alt }}" loading="lazy" decoding="async" class="size-24 shrink-0 rounded-full object-cover">
                    @else
                        @include('onizleme.yon-b.partials.initials', ['name' => $president['name'], 'class' => 'size-24 shrink-0 rounded-full text-xl', 'bg' => 'bg-white'])
                    @endif
                    <div>
                        <p class="text-base font-semibold text-ink">{{ $president['name'] }}</p>
                        <p class="text-sm text-ink-muted">{{ $president['title'] }}</p>
                        <a href="/hakkimizda/baskandan-mesaj" class="mt-1 inline-flex min-h-11 items-center gap-1 text-base font-medium text-navy hover:underline">
                            Mesajın tamamı
                            <svg aria-hidden="true" focusable="false" viewBox="0 0 16 16" class="size-4"><path d="M3 8h10M9 4l4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </a>
                    </div>
                </figcaption>
            </figure>
        </div>
    </section>

    {{-- 6. Public benefit strip: hairlines above and below, centered label --}}
    <section data-section="public-benefit" class="border-y border-line bg-white py-8">
        <div class="mx-auto max-w-3xl px-4 text-center md:px-6">
            <h2 class="text-sm font-medium text-navy-soft">Kamu yararına çalışan dernek</h2>
            <p class="mt-2 text-base text-ink">{{ $content->publicBenefitText() }}</p>
        </div>
    </section>

    {{-- 7. Membership band: tinted, title left, actions right --}}
    <section data-section="membership-band" aria-labelledby="uyelik-baslik" class="bg-navy-tint py-10 md:py-12">
        <div class="mx-auto flex max-w-site flex-col gap-6 px-4 md:flex-row md:items-center md:justify-between md:px-6">
            <div>
                <h2 id="uyelik-baslik" class="font-serif text-2xl font-semibold text-navy">Aramıza katılın</h2>
                <p class="mt-1 text-base text-ink">MÜMDER'e üye olun, mezunlar topluluğunun bir parçası olun.</p>
            </div>
            <div>
                <a href="/uye-ol" class="inline-flex h-12 items-center justify-center rounded-sm bg-navy px-6 text-base font-semibold text-white transition-colors duration-150 hover:bg-navy-dark">Üye Ol</a>
            </div>
        </div>
    </section>
@endsection
