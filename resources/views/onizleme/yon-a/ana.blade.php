@extends('onizleme.yon-a.layout')

@section('title', 'Ana Sayfa')

@section('content')
    @php
        $sliderPosts = $content->sliderPosts();
        $latestPosts = $content->latestPosts(3);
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

    {{-- 1. News slider --}}
    <section data-section="slider" data-surface="dark" x-data="newsSlider" x-bind="region" aria-roledescription="carousel" aria-label="Öne çıkan haberler" class="relative bg-navy text-white">
        <div :aria-live="liveMode" aria-live="off">
            @forelse ($sliderPosts as $post)
                @php($date = $dateOf($post))
                <article data-slide role="group" aria-roledescription="slide" aria-label="{{ $loop->iteration }} / {{ $loop->count }}" @if (! $loop->first) hidden @endif class="relative grid md:h-120">
                    <div class="aspect-4/3 overflow-hidden bg-navy-dark md:col-start-1 md:row-start-1 md:aspect-auto md:h-full">
                        @if ($post->coverUrl('1440'))
                            <img
                                src="{{ $post->coverUrl('1440') }}"
                                @if ($post->coverSrcset()) srcset="{{ $post->coverSrcset() }}" sizes="100vw" @endif
                                alt="{{ $post->cover_alt }}"
                                loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                                @if ($loop->first) fetchpriority="high" @endif
                                decoding="async"
                                class="size-full object-cover"
                            >
                        @endif
                    </div>

                    <div class="bg-navy md:col-start-1 md:row-start-1 md:self-end md:bg-transparent md:bg-linear-to-t md:from-navy/90 md:via-navy/85 md:via-75% md:to-transparent">
                        <div class="mx-auto w-full max-w-site px-4 py-6 md:px-6 md:pb-20 md:pt-20 lg:pb-8">
                            <div class="max-w-3xl lg:max-w-2xl xl:max-w-3xl">
                                @if ($date)
                                    <p class="text-sm text-navy-tint"><time datetime="{{ $date->toDateString() }}">{{ $date->translatedFormat('j F Y') }}</time></p>
                                @endif
                                <h2 class="mt-1 line-clamp-2 font-serif text-2xl font-semibold text-white">
                                    <a href="/medya/haberler/{{ $post->slug }}" class="after:absolute after:inset-0 hover:underline focus-visible:outline-offset-4">{{ $post->title }}</a>
                                </h2>
                                <p class="mt-2 line-clamp-1 text-base text-white">{{ $excerptOf($post) }}</p>
                            </div>
                        </div>
                    </div>
                </article>
            @empty
                <div class="mx-auto max-w-site px-4 py-16 md:px-6">
                    <h2 class="font-serif text-2xl font-semibold text-white">Henüz yayımlanmış haber yok.</h2>
                </div>
            @endforelse
        </div>

        @if ($sliderPosts->count() > 1)
            <div class="pointer-events-none z-10 pb-6 md:absolute md:inset-x-0 md:bottom-0 md:pb-8">
                <div class="mx-auto flex max-w-site items-center gap-2 px-4 md:justify-end md:px-6">
                    <button type="button" aria-label="Önceki haber" @click="prev" class="pointer-events-auto inline-flex size-11 items-center justify-center rounded-sm border border-white text-white transition-colors duration-150 hover:bg-white hover:text-navy">
                        <svg aria-hidden="true" focusable="false" viewBox="0 0 16 16" class="size-5"><path d="M10 3L5 8l5 5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                    <p data-counter x-text="counter" class="pointer-events-auto min-w-14 text-center text-sm tabular-nums text-white">1 / {{ $sliderPosts->count() }}</p>
                    <button type="button" aria-label="Sonraki haber" @click="next" class="pointer-events-auto inline-flex size-11 items-center justify-center rounded-sm border border-white text-white transition-colors duration-150 hover:bg-white hover:text-navy">
                        <svg aria-hidden="true" focusable="false" viewBox="0 0 16 16" class="size-5"><path d="M6 3l5 5-5 5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                    <button type="button" x-show="canAutoplay" :aria-label="toggleLabel" aria-label="Otomatik geçişi durdur" @click="toggle" class="pointer-events-auto inline-flex size-11 items-center justify-center rounded-sm border border-white text-white transition-colors duration-150 hover:bg-white hover:text-navy">
                        <svg x-show="playing" aria-hidden="true" focusable="false" viewBox="0 0 16 16" class="size-5"><path d="M5 3v10M11 3v10" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                        <svg x-show="stopped" x-cloak aria-hidden="true" focusable="false" viewBox="0 0 16 16" class="size-5"><path d="M5 3l8 5-8 5z" fill="currentColor"/></svg>
                    </button>
                </div>
            </div>
        @endif
    </section>

    {{-- 2. Stats --}}
    <section data-section="stats" data-surface="dark" aria-labelledby="sayilar-baslik" class="bg-navy py-12 text-white md:py-16">
        <div class="mx-auto max-w-site px-4 md:px-6">
            @if (collect($stats)->contains('placeholder', true))
                @include('onizleme.yon-a.partials.placeholder', ['tone' => 'dark'])
            @endif
            <h2 id="sayilar-baslik" class="text-center font-serif text-2xl font-semibold text-white">Sayılarla MÜMDER</h2>
            <dl class="mt-8 grid grid-cols-2 gap-x-4 gap-y-8 text-center lg:grid-cols-4">
                @foreach ($stats as $stat)
                    <div class="flex flex-col-reverse gap-1">
                        <dt class="text-sm text-navy-tint">{{ $stat['label'] }}</dt>
                        <dd class="font-serif text-3xl font-semibold text-white">{{ $stat['value'] }}{{ $stat['suffix'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- 3. Latest news --}}
    <section data-section="latest-news" aria-labelledby="haberler-baslik" class="bg-white py-12 md:py-16">
        <div class="mx-auto max-w-site px-4 md:px-6">
            <div class="flex items-end justify-between gap-4">
                <h2 id="haberler-baslik" class="font-serif text-2xl font-semibold text-navy">Son Haberler</h2>
                <a href="/medya/haberler" class="inline-flex min-h-11 items-center gap-1 whitespace-nowrap text-base font-medium text-navy hover:underline">
                    Tüm haberler
                    <svg aria-hidden="true" focusable="false" viewBox="0 0 16 16" class="size-4"><path d="M3 8h10M9 4l4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </a>
            </div>

            <ul class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($latestPosts as $post)
                    @php($date = $dateOf($post))
                    <li>
                        <article class="relative flex h-full flex-col overflow-hidden rounded-sm border border-line bg-white transition-colors duration-150 hover:border-navy has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-navy">
                            @if ($post->coverUrl('960'))
                                <img
                                    src="{{ $post->coverUrl('960') }}"
                                    @if ($post->coverSrcset()) srcset="{{ $post->coverSrcset() }}" sizes="(min-width: 64rem) 25rem, (min-width: 48rem) 50vw, 100vw" @endif
                                    alt="{{ $post->cover_alt }}"
                                    loading="lazy"
                                    decoding="async"
                                    class="aspect-3/2 w-full object-cover"
                                >
                            @endif
                            <div class="flex flex-1 flex-col p-5">
                                @if ($date)
                                    <p class="text-sm text-navy-soft"><time datetime="{{ $date->toDateString() }}">{{ $date->translatedFormat('j F Y') }}</time></p>
                                @endif
                                <h3 class="mt-2 line-clamp-3 text-lg font-semibold text-ink">
                                    <a href="/medya/haberler/{{ $post->slug }}" class="after:absolute after:inset-0 hover:underline focus-visible:outline-none">{{ $post->title }}</a>
                                </h3>
                                <p class="mt-2 line-clamp-3 text-base text-ink-muted">{{ $excerptOf($post) }}</p>
                            </div>
                        </article>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- 4. Services --}}
    <section data-section="services" aria-labelledby="hizmetler-baslik" class="bg-surface-muted py-12 md:py-16">
        <div class="mx-auto max-w-site px-4 md:px-6">
            @if (collect($services)->contains('placeholder', true))
                @include('onizleme.yon-a.partials.placeholder')
            @endif
            <h2 id="hizmetler-baslik" class="font-serif text-2xl font-semibold text-navy">Neler Sunuyoruz</h2>

            <ul class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($services as $service)
                    <li>
                        <article class="relative flex h-full flex-col rounded-sm border border-line border-t-3 border-t-navy bg-white p-6 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-navy">
                            <h3 class="text-lg font-semibold text-ink">
                                @if ($service['link'])
                                    <a href="{{ $service['link'] }}" class="after:absolute after:inset-0 hover:underline focus-visible:outline-none">{{ $service['title'] }}</a>
                                @else
                                    {{ $service['title'] }}
                                @endif
                            </h3>
                            <p class="mt-2 text-base text-ink">{{ $service['description'] }}</p>
                            @if ($service['link'])
                                <span aria-hidden="true" class="mt-auto inline-flex items-center gap-1 pt-4 text-sm font-medium text-navy">
                                    Ayrıntılar
                                    <svg focusable="false" viewBox="0 0 16 16" class="size-4"><path d="M3 8h10M9 4l4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                </span>
                            @endif
                        </article>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- 5. Message from the president --}}
    <section data-section="president" aria-labelledby="baskan-baslik" class="bg-white py-12 md:py-16">
        <div class="mx-auto max-w-site px-4 md:px-6">
            @if ($president['placeholder'])
                @include('onizleme.yon-a.partials.placeholder')
            @endif
            <h2 id="baskan-baslik" class="font-serif text-2xl font-semibold text-navy">Başkan'dan Mesaj</h2>

            <figure class="mt-8 flex flex-col gap-6 md:flex-row md:items-start md:gap-8">
                @if ($president['photoUrl'])
                    <img src="{{ $president['photoUrl'] }}" alt="{{ filled($homepage->president_photo_alt) ? $homepage->president_photo_alt : $president['name'] }}" loading="lazy" decoding="async" class="size-40 shrink-0 rounded-sm object-cover">
                @else
                    @include('onizleme.yon-a.partials.initials', ['name' => $president['name'], 'class' => 'size-40 shrink-0 rounded-sm text-2xl'])
                @endif

                <div class="max-w-3xl">
                    <blockquote>
                        <p class="font-serif text-xl text-navy">“{{ $president['quote'] }}”</p>
                    </blockquote>
                    <figcaption class="mt-4">
                        <p class="text-base font-semibold text-ink">{{ $president['name'] }}</p>
                        <p class="text-sm text-ink-muted">{{ $president['title'] }}</p>
                        <a href="/hakkimizda/baskandan-mesaj" class="mt-3 inline-flex min-h-11 items-center gap-1 text-base font-medium text-navy hover:underline">
                            Mesajın tamamı
                            <svg aria-hidden="true" focusable="false" viewBox="0 0 16 16" class="size-4"><path d="M3 8h10M9 4l4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </a>
                    </figcaption>
                </div>
            </figure>
        </div>
    </section>

    {{-- 6. Public benefit strip --}}
    <section data-section="public-benefit" class="bg-navy-tint py-6">
        <h2 class="sr-only">Kamu yararı</h2>
        <div class="mx-auto max-w-site px-4 md:px-6">
            <p class="border-l-4 border-navy py-1 pl-4 text-base text-ink">{{ $content->publicBenefitText() }}</p>
        </div>
    </section>

    {{-- 7. Membership band --}}
    <section data-section="membership-band" data-surface="dark" aria-labelledby="uyelik-baslik" class="bg-navy py-10 text-white md:py-12">
        <div class="mx-auto flex max-w-site flex-col gap-6 px-4 md:flex-row md:items-center md:justify-between md:px-6">
            <div>
                <h2 id="uyelik-baslik" class="font-serif text-xl font-semibold text-white">Aramıza katılın</h2>
                <p class="mt-1 text-base text-navy-tint">MÜMDER'e üye olun, mezunlar topluluğunun bir parçası olun.</p>
            </div>
            <a href="/uye-ol" class="inline-flex h-12 shrink-0 items-center justify-center rounded-sm bg-white px-6 text-base font-semibold text-navy transition-colors duration-150 hover:bg-navy-tint">Üye Ol</a>
        </div>
    </section>
@endsection
