{{--
    Home page direction B, "Editoryal Modern": a good magazine or university journal. Warm paper ground, ink text, one brand
    colour (#003366) for the big blocks, 1 px ink hairlines instead of shadows, sharp corners, very large serif headlines and
    numbered section labels ("01 — Haberler"). Local preview only (see OnizlemeController::anaSayfa): a full HTML document with
    its own header and footer. Tokens live in resources/css/onizleme/ana-sayfa-b.css.

    Behaviour: the hero reuses the shared Alpine `slider` (resources/js/components/slider.js); its numbered headline list is
    resources/js/components/yon-b-headlines.js and the photo strip buttons resources/js/components/yon-b-strip.js.
    The mega menu and dropdowns reuse `disclosure`, the phone drawer is <x-nav.mobile-menu> (`mobileMenu`).

    Rhythm: hero (paper) · Sayılarla MÜMDER (navy) · Son Haberler (white) · Neler Sunuyoruz (paper) · Galeri (white) ·
    Başkan'dan Mesaj (paper) · Değerli Mezunlarımız (white) · Etkinlikler (paper) · kamu yararı (paper-deep) · üyelik (navy) · footer (ink).
--}}
@php
    $buttons = $headerMenu->filter(fn ($node) => $node->isButton)->values();
    $links = $headerMenu->reject(fn ($node) => $node->isButton)->values();
    $primary = $buttons->first(fn ($node) => $node->buttonStyle === \App\Enums\ButtonStyle::Solid);

    $posts = $latestPosts->values();
    $slideList = $slides->values();
    $count = $slideList->count();

    // Section labels: Inter 15 px, numbered, not in capitals.
    $kicker = 'text-sm font-medium text-ink-muted';
    $title = 'font-serif text-h2 font-semibold tracking-display text-ink';
    $metaLine = 'text-sm font-medium text-ink-muted';
    $arrowLink = 'inline-flex min-h-11 items-center gap-2 text-md font-semibold text-navy underline decoration-transparent decoration-2 underline-offset-8 transition-colors duration-150 hover:decoration-current';
    $ctrl = 'inline-flex size-11 items-center justify-center rounded-sm border border-ink bg-transparent text-ink transition-colors duration-150 hover:bg-ink hover:text-white';

    // Footer data, as the shared footer reads it.
    $names = ['instagram' => 'Instagram', 'facebook' => 'Facebook', 'linkedin' => 'LinkedIn', 'x' => 'X', 'youtube' => 'YouTube', 'nsosyal' => 'NSosyal'];
    $accounts = collect($names)
        ->map(fn ($name, $key) => ['icon' => $key, 'label' => 'MÜMDER '.$name, 'url' => trim((string) $social->{$key})])
        ->filter(fn ($account) => preg_match('/^https?:\/\/[^\s<>"]+$/i', $account['url']) === 1);
    $phone = trim((string) $general->phone);
    $email = trim((string) $general->email);
    $footerColumns = $footerMenu->filter(fn ($node) => $node->children->isNotEmpty())->values();
    $footerFlat = $footerMenu->filter(fn ($node) => $node->children->isEmpty())->values();
    $footerTotal = 1 + $footerColumns->count() + (($phone !== '' || $email !== '' || $accounts->isNotEmpty()) ? 1 : 0);
    $footerLink = 'inline-flex min-h-11 items-center text-base text-white underline decoration-transparent decoration-2 underline-offset-4 transition-colors duration-150 hover:decoration-current';

    // Address of a header entry by its label ("Etkinlikler", "Değerli Mezunlarımız").
    $findUrl = function ($nodes, string $label) use (&$findUrl): ?string {
        foreach ($nodes as $node) {
            if ($node->label === $label && filled($node->url)) {
                return $node->url;
            }

            if (($found = $findUrl($node->children, $label)) !== null) {
                return $found;
            }
        }

        return null;
    };
    $eventsUrl = $findUrl($headerMenu, 'Etkinlikler');
    $alumniUrl = $findUrl($headerMenu, 'Değerli Mezunlarımız');
    $newsUrl = $findUrl($headerMenu, 'Haberler') ?? '/medya/haberler';
    $galleryUrl = $findUrl($headerMenu, 'Galeri');

    $stripWidths = ['w-64 md:w-80', 'w-72 md:w-112', 'w-60 md:w-72'];
    $statPlaceholder = $stats === [];
    $statList = $statPlaceholder
        ? array_map(fn ($n) => ['label' => 'Rakam girilecek', 'value' => '—'], range(1, 4))
        : array_map(fn ($stat) => ['label' => $stat['label'], 'value' => $stat['value'].($stat['suffix'] ?? '')], $stats);
@endphp
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Yön B · Ana sayfa | MÜMDER</title>
    @vite(['resources/css/onizleme/ana-sayfa-b.css', 'resources/js/site.js'])
</head>
<body>
    <a href="#icerik" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:bg-white focus:px-4 focus:py-3 focus:text-md focus:font-semibold focus:text-navy focus:outline-2 focus:outline-navy">İçeriğe geç</a>

    {{-- Header: paper, logo, centred menu, one hairline of ink below. --}}
    <header class="relative z-40 border-b border-ink bg-paper">
        <x-container class="flex h-20 items-center justify-between gap-4 lg:h-24">
            <x-logo tone="dark" size="lg" class="shrink-0" />

            <nav aria-label="Ana menü" class="hidden h-full min-w-0 flex-1 justify-center lg:flex">
                <ul class="flex h-full items-stretch">
                    @foreach ($links as $node)
                        @php
                            $panelId = 'b-menu-panel-'.$loop->iteration;
                            $isMega = $node->children->contains(fn ($child) => $child->children->isNotEmpty());
                            $tag = $node->url ? 'a' : 'span';
                            $ownLink = filled($node->url) && ! $node->children->contains(fn ($child) => $child->url === $node->url);
                            $itemClass = 'inline-flex h-full items-center gap-1 border-b-2 border-transparent px-2 text-md font-medium whitespace-nowrap text-ink transition-colors duration-150 hover:border-navy hover:text-navy xl:px-3';
                        @endphp

                        @if ($node->children->isEmpty())
                            <li class="flex">
                                <{{ $tag }} @if ($node->url) href="{{ $node->url }}" @endif class="{{ $itemClass }}">{{ $node->label }}</{{ $tag }}>
                            </li>
                        @else
                            <li x-data="disclosure" x-bind="root" @class(['flex', 'relative' => ! $isMega])>
                                <button type="button" x-ref="trigger" x-bind="trigger" aria-expanded="false" aria-controls="{{ $panelId }}" class="group {{ $itemClass }}">
                                    {{ $node->label }}
                                    <x-icon name="chevron-down" class="size-4 transition-transform duration-150 group-aria-expanded:rotate-180" />
                                </button>

                                @if ($isMega)
                                    {{-- Mega menu: full-width panel under the header line. Columns on the left, the description of the entry on the right. --}}
                                    <div id="{{ $panelId }}" x-bind="panel" x-cloak class="absolute inset-x-0 top-full z-50 border-b border-ink bg-white shadow-sm">
                                        <x-container class="grid gap-10 py-10 lg:grid-cols-12">
                                            <div @class(['columns-3 gap-x-10', 'lg:col-span-8' => filled($node->description), 'lg:col-span-12' => ! filled($node->description)])>
                                                @foreach ($node->children as $child)
                                                    @php $headingTag = $child->url ? 'a' : 'span'; @endphp
                                                    <div class="mb-6 break-inside-avoid">
                                                        <p class="border-b border-ink/20 font-serif text-xl font-semibold text-navy">
                                                            <{{ $headingTag }} @if ($child->url) href="{{ $child->url }}" @endif class="flex min-h-11 items-center underline decoration-transparent decoration-2 underline-offset-4 transition-colors duration-150 hover:decoration-current">{{ $child->label }}</{{ $headingTag }}>
                                                        </p>
                                                        @if ($child->children->isNotEmpty())
                                                            <ul>
                                                                @foreach ($child->children as $grandchild)
                                                                    @php $grandchildTag = $grandchild->url ? 'a' : 'span'; @endphp
                                                                    <li><{{ $grandchildTag }} @if ($grandchild->url) href="{{ $grandchild->url }}" @endif class="flex min-h-11 items-center text-base text-ink underline decoration-transparent decoration-2 underline-offset-4 transition-colors duration-150 hover:text-navy hover:decoration-current">{{ $grandchild->label }}</{{ $grandchildTag }}></li>
                                                                @endforeach
                                                            </ul>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>

                                            @if (filled($node->description))
                                                <div class="flex flex-col justify-center bg-navy-tint p-8 lg:col-span-4">
                                                    <p class="font-serif text-2xl font-semibold tracking-tight text-navy">{{ $node->label }}</p>
                                                    <p class="mt-3 text-base text-ink">{{ $node->description }}</p>
                                                    @if ($node->url)
                                                        <a href="{{ $node->url }}" class="{{ $arrowLink }} mt-4 self-start">
                                                            {{ $node->label }} sayfası
                                                            <x-icon name="arrow-right" class="size-4" />
                                                        </a>
                                                    @endif
                                                </div>
                                            @endif
                                        </x-container>
                                    </div>
                                @else
                                    <div id="{{ $panelId }}" x-bind="panel" x-cloak class="absolute top-full left-0 z-50 min-w-64 border border-ink bg-white py-2 shadow-sm">
                                        <ul>
                                            @if ($ownLink)
                                                <li class="mb-1 border-b border-ink/20 pb-1">
                                                    <a href="{{ $node->url }}" class="flex min-h-11 items-center gap-2 px-4 text-base font-semibold text-navy transition-colors duration-150 hover:bg-navy-tint">
                                                        {{ $node->label }} sayfası
                                                        <x-icon name="arrow-right" class="size-4" />
                                                    </a>
                                                </li>
                                            @endif
                                            @foreach ($node->children as $child)
                                                @php $childTag = $child->url ? 'a' : 'span'; @endphp
                                                <li><{{ $childTag }} @if ($child->url) href="{{ $child->url }}" @endif class="flex min-h-11 items-center px-4 text-base text-ink transition-colors duration-150 hover:bg-navy-tint hover:text-navy">{{ $child->label }}</{{ $childTag }}></li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif
                            </li>
                        @endif
                    @endforeach
                </ul>
            </nav>

            <div data-header-buttons class="hidden shrink-0 items-center gap-2 lg:flex xl:gap-3">
                @foreach ($buttons as $node)
                    <x-button
                        size="md"
                        :variant="$node->buttonStyle === \App\Enums\ButtonStyle::Solid ? 'solid' : 'outline'"
                        :href="$node->url"
                        :as="$node->url ? null : 'span'"
                        class="text-md! max-xl:px-4!"
                    >{{ $node->label }}</x-button>
                @endforeach
            </div>

            <div data-mobile-bar class="flex shrink-0 items-center gap-2 lg:hidden">
                <x-nav.mobile-menu :links="$links" :buttons="$buttons" />

                @if ($primary)
                    <x-button size="sm" variant="solid" :href="$primary->url" :as="$primary->url ? null : 'span'" class="max-sm:px-3">{{ $primary->label }}</x-button>
                @endif
            </div>
        </x-container>
    </header>

    <main id="icerik" tabindex="-1" class="focus:outline-none">
        <h1 class="sr-only">Marmara Üniversitesi Mezun ve Mensupları Derneği</h1>

        {{-- Hero: headline on the left (5/12), a large picture on the right (7/12) that runs to the edge of the window; numbered headline list below. --}}
        @if ($count > 0)
            <section
                data-section="slider"
                data-hero
                @if ($count > 1) x-data="slider" x-bind="region" @endif
                aria-roledescription="carousel"
                aria-label="Öne çıkan haberler"
                class="bg-paper"
            >
                <div @if ($count > 1) :aria-live="live" @endif aria-live="off">
                    @foreach ($slideList as $post)
                        @php
                            $day = $post->published_at === null ? null : \Illuminate\Support\Carbon::instance($post->published_at)->timezone('Europe/Istanbul');
                            $excerpt = $post->excerptText(200);
                        @endphp
                        <div
                            data-slide
                            role="group"
                            aria-roledescription="slide"
                            aria-label="{{ $loop->iteration }} / {{ $count }}"
                            @if (! $loop->first) hidden @endif
                            class="group relative flex flex-col lg:grid lg:min-h-hero lg:grid-cols-12 lg:pl-gutter"
                        >
                            {{-- A grid item with z-index, not "relative": the stretched title link then spans the whole slide. --}}
                            <div class="z-10 order-2 flex min-w-0 flex-col justify-center px-4 py-10 md:px-6 lg:order-1 lg:col-span-5 lg:py-10 lg:pr-10 lg:pl-0">
                                <p class="{{ $kicker }}">
                                    <span class="tabular-nums">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span> — Öne çıkan haber
                                    @if ($day)
                                        <span aria-hidden="true">·</span> <time datetime="{{ $day->toDateString() }}">{{ $day->translatedFormat('j F Y') }}</time>
                                    @endif
                                </p>

                                <h2 class="mt-5 line-clamp-5 font-serif text-display font-semibold tracking-display break-words text-ink">
                                    <a href="{{ $post->url() }}" class="underline decoration-transparent decoration-4 underline-offset-8 transition-colors duration-150 group-hover:decoration-navy after:absolute after:inset-0 focus-visible:outline-offset-4">{{ $post->title }}</a>
                                </h2>

                                @if (filled($excerpt))
                                    <p class="mt-6 line-clamp-2 max-w-xl text-base text-ink-muted md:text-lg">{{ $excerpt }}</p>
                                @endif

                                <span aria-hidden="true" class="mt-8 inline-flex min-h-14 items-center gap-2 self-start rounded-md border border-navy bg-navy px-8 text-lg font-semibold text-white transition-colors duration-150 group-hover:bg-navy-dark">
                                    Haberi oku
                                    <x-icon name="arrow-right" class="size-5" />
                                </span>
                            </div>

                            <div class="relative order-1 aspect-3/2 overflow-hidden bg-paper-deep lg:order-2 lg:col-span-7 lg:aspect-auto">
                                <x-image
                                    :src="$post->coverUrl('1440')"
                                    :srcset="$post->coverSrcset()"
                                    sizes="(min-width: 1024px) 58vw, 100vw"
                                    :alt="(string) $post->cover_alt"
                                    :redundant-with="$post->title"
                                    :eager="$loop->first"
                                    class="absolute inset-0 size-full object-cover object-top transition-transform duration-200 motion-safe:group-hover:scale-103"
                                />
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Numbered headline list: 1 to N, the active one marked; a press steps the slider to that slide. --}}
                <div class="border-t border-ink">
                    <x-container class="py-6 md:py-8">
                        <div class="flex items-center justify-between gap-4">
                            <h2 class="font-sans text-sm font-medium text-ink-muted">Manşetler</h2>

                            @if ($count > 1)
                                <div x-cloak data-slider-controls class="flex items-center gap-2">
                                    <button type="button" aria-label="Önceki slayt" @click="prev" class="{{ $ctrl }}">
                                        <x-icon name="arrow-left" class="size-5" />
                                    </button>
                                    <p x-text="counter" class="min-w-14 text-center text-sm font-semibold text-ink tabular-nums">1 / {{ $count }}</p>
                                    <button type="button" aria-label="Sonraki slayt" @click="next" class="{{ $ctrl }}">
                                        <x-icon name="arrow-right" class="size-5" />
                                    </button>
                                    <button type="button" x-show="canAutoplay" :aria-label="toggleLabel" aria-label="Durdur" @click="toggle" class="inline-flex min-h-11 items-center gap-2 rounded-sm border border-ink px-3 text-sm font-semibold text-ink transition-colors duration-150 hover:bg-ink hover:text-white">
                                        <span x-show="playing"><x-icon name="pause" class="size-4" /></span>
                                        <span x-show="stopped" x-cloak><x-icon name="play" class="size-4" /></span>
                                        <span x-text="toggleLabel" class="max-sm:sr-only">Durdur</span>
                                    </button>
                                </div>
                            @endif
                        </div>

                        @if ($count > 1)
                            <div x-data="yonBHeadlines" x-cloak>
                                <ol class="mt-4 grid gap-x-6 sm:grid-cols-2 lg:grid-cols-5">
                                    @foreach ($slideList as $post)
                                        <li>
                                            <button
                                                type="button"
                                                x-bind="headline"
                                                data-index="{{ $loop->index }}"
                                                aria-current="{{ $loop->first ? 'true' : 'false' }}"
                                                class="group/headline flex min-h-14 w-full items-start gap-3 border-t-4 border-ink/15 py-4 text-left text-ink-muted transition-colors duration-150 hover:border-navy hover:text-navy aria-[current=true]:border-navy aria-[current=true]:text-navy"
                                            >
                                                <span class="font-serif text-xl leading-none font-semibold text-navy tabular-nums">{{ $loop->iteration }}</span>
                                                <span class="line-clamp-3 text-md font-medium group-aria-[current=true]/headline:font-semibold">{{ $post->title }}</span>
                                            </button>
                                        </li>
                                    @endforeach
                                </ol>
                            </div>
                        @endif
                    </x-container>
                </div>
            </section>
        @endif

        {{-- 01 Sayılarla MÜMDER: navy, huge serif figures divided by hairlines. --}}
        <section data-section="stats" aria-labelledby="b-sayilar" data-surface="dark" class="border-t border-ink bg-navy text-white">
            <x-container class="py-20 md:py-28">
                <div class="flex flex-wrap items-end justify-between gap-6">
                    <div>
                        <p class="text-sm font-medium text-navy-pale">01 — Sayılarla MÜMDER</p>
                        <h2 id="b-sayilar" class="mt-4 font-serif text-h2 font-semibold tracking-display text-white">Sayılarla MÜMDER</h2>
                    </div>
                    @if ($statPlaceholder)
                        <p class="inline-flex min-h-9 items-center border border-white px-3 text-sm font-semibold text-white">Örnek</p>
                    @endif
                </div>

                <dl class="mt-14 grid border-b border-white/40 sm:grid-cols-2 lg:grid-cols-4 md:mt-20">
                    @foreach ($statList as $stat)
                        <div class="flex flex-col-reverse justify-end border-t border-white/40 py-8 sm:odd:pr-8 sm:even:pl-8 lg:px-8 lg:py-10 lg:first:pl-0 lg:last:pr-0 lg:not-first:border-l">
                            <dt class="mt-3 text-base text-navy-pale">{{ $stat['label'] }}</dt>
                            <dd class="font-serif text-figure font-normal tracking-display tabular-nums">{{ $stat['value'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-container>
        </section>

        {{-- 02 Son Haberler: magazine grid, 1 large + 2 medium + 4 small. --}}
        @if ($posts->isNotEmpty())
            <section data-section="latest_news" aria-labelledby="b-haberler" class="border-t border-ink bg-white">
                <x-container class="py-20 md:py-28">
                    <div class="flex flex-col gap-6 md:flex-row md:items-end md:justify-between">
                        <div>
                            <p class="{{ $kicker }}">02 — Haberler</p>
                            <h2 id="b-haberler" class="{{ $title }} mt-4">Son Haberler</h2>
                        </div>
                        <a href="{{ $newsUrl }}" class="{{ $arrowLink }}">
                            Tüm haberler
                            <x-icon name="arrow-right" class="size-4" />
                        </a>
                    </div>

                    <div class="mt-12 grid gap-x-10 gap-y-14 md:mt-16 lg:grid-cols-12">
                        @if ($big = $posts->get(0))
                            @php $bigDay = $big->published_at === null ? null : \Illuminate\Support\Carbon::instance($big->published_at)->timezone('Europe/Istanbul'); @endphp
                            <article class="group relative lg:col-span-7">
                                <div class="aspect-3/2 overflow-hidden bg-paper-deep">
                                    <x-image :src="$big->coverUrl('1440')" :srcset="$big->coverSrcset()" sizes="(min-width: 1024px) 700px, 100vw" :alt="(string) $big->cover_alt" :redundant-with="$big->title" class="size-full object-cover transition-transform duration-200 motion-safe:group-hover:scale-103" />
                                </div>
                                @if ($bigDay)
                                    <p class="{{ $metaLine }} mt-6"><time datetime="{{ $bigDay->toDateString() }}">{{ $bigDay->translatedFormat('j F Y') }}</time></p>
                                @endif
                                <h3 class="mt-3 font-serif text-3xl font-semibold tracking-display break-words text-ink">
                                    <a href="{{ $big->url() }}" class="underline decoration-transparent decoration-2 underline-offset-8 transition-colors duration-150 group-hover:decoration-navy after:absolute after:inset-0">{{ $big->title }}</a>
                                </h3>
                                <p class="mt-4 line-clamp-3 max-w-2xl text-base text-ink-muted md:text-lg">{{ $big->excerptText(220) }}</p>
                            </article>
                        @endif

                        @if ($posts->count() > 1)
                            <div class="flex flex-col gap-10 lg:col-span-5 lg:border-l lg:border-ink lg:pl-10">
                                @foreach ($posts->slice(1, 2) as $post)
                                    @php $day = $post->published_at === null ? null : \Illuminate\Support\Carbon::instance($post->published_at)->timezone('Europe/Istanbul'); @endphp
                                    <article class="group relative grid grid-cols-5 gap-5 {{ $loop->first ? '' : 'border-t border-ink pt-10' }}">
                                        <div class="col-span-2 aspect-4/5 self-start overflow-hidden bg-paper-deep">
                                            <x-image :src="$post->coverUrl()" :srcset="$post->coverSrcset()" sizes="(min-width: 1024px) 200px, 40vw" :alt="(string) $post->cover_alt" :redundant-with="$post->title" class="size-full object-cover transition-transform duration-200 motion-safe:group-hover:scale-103" />
                                        </div>
                                        <div class="col-span-3 min-w-0">
                                            @if ($day)
                                                <p class="{{ $metaLine }}"><time datetime="{{ $day->toDateString() }}">{{ $day->translatedFormat('j F Y') }}</time></p>
                                            @endif
                                            <h3 class="mt-2 font-serif text-xl font-semibold tracking-tight break-words text-ink md:text-2xl">
                                                <a href="{{ $post->url() }}" class="underline decoration-transparent decoration-2 underline-offset-4 transition-colors duration-150 group-hover:decoration-navy after:absolute after:inset-0">{{ $post->title }}</a>
                                            </h3>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        @endif

                        @if ($posts->count() > 3)
                            <div class="grid gap-x-10 gap-y-12 border-t border-ink pt-10 sm:grid-cols-2 lg:col-span-12 lg:grid-cols-4">
                                @foreach ($posts->slice(3, 4) as $post)
                                    @php $day = $post->published_at === null ? null : \Illuminate\Support\Carbon::instance($post->published_at)->timezone('Europe/Istanbul'); @endphp
                                    <article class="group relative">
                                        <div class="aspect-4/3 overflow-hidden bg-paper-deep">
                                            <x-image :src="$post->coverUrl()" :srcset="$post->coverSrcset()" sizes="(min-width: 1024px) 290px, (min-width: 640px) 45vw, 100vw" :alt="(string) $post->cover_alt" :redundant-with="$post->title" class="size-full object-cover transition-transform duration-200 motion-safe:group-hover:scale-103" />
                                        </div>
                                        @if ($day)
                                            <p class="{{ $metaLine }} mt-4"><time datetime="{{ $day->toDateString() }}">{{ $day->translatedFormat('j F Y') }}</time></p>
                                        @endif
                                        <h3 class="mt-2 font-serif text-lg font-semibold tracking-tight break-words text-ink">
                                            <a href="{{ $post->url() }}" class="underline decoration-transparent decoration-2 underline-offset-4 transition-colors duration-150 group-hover:decoration-navy after:absolute after:inset-0">{{ $post->title }}</a>
                                        </h3>
                                    </article>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </x-container>
            </section>
        @endif

        {{-- 03 Neler Sunuyoruz: sticky title on the left, a large numbered list on the right. --}}
        @if ($services !== [])
            <section data-section="services" aria-labelledby="b-hizmetler" class="border-t border-ink bg-paper">
                <x-container class="py-20 md:py-28">
                    <div class="grid gap-12 lg:grid-cols-12 lg:gap-16">
                        <div class="self-start lg:sticky lg:top-10 lg:col-span-4">
                            <p class="{{ $kicker }}">03 — Hizmetler</p>
                            <h2 id="b-hizmetler" class="{{ $title }} mt-4">Neler Sunuyoruz</h2>
                            <p class="mt-6 max-w-sm text-base text-ink-muted md:text-lg">Mezunlarımıza ve üniversitemize sunduğumuz hizmetler.</p>
                        </div>

                        <ol class="border-t border-ink lg:col-span-8 lg:-mx-6">
                            @foreach ($services as $service)
                                @php $linked = filled($service['link']); @endphp
                                <li class="group relative flex gap-5 border-b border-ink py-8 transition-colors duration-150 hover:bg-white md:gap-8 lg:px-6">
                                    <span class="w-12 shrink-0 font-serif text-2xl font-normal text-navy tabular-nums md:w-16 md:text-3xl">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                    <div class="min-w-0 flex-1">
                                        <h3 class="font-serif text-2xl font-semibold tracking-tight break-words text-ink">
                                            @if ($linked)
                                                <a href="{{ $service['link'] }}" class="underline decoration-transparent decoration-2 underline-offset-4 transition-colors duration-150 group-hover:decoration-navy after:absolute after:inset-0">{{ $service['title'] }}</a>
                                            @else
                                                {{ $service['title'] }}
                                            @endif
                                        </h3>
                                        <p class="mt-2 max-w-xl text-base text-ink-muted">{{ $service['description'] }}</p>
                                    </div>
                                    @if ($linked)
                                        <x-icon name="arrow-right" class="mt-2 size-6 shrink-0 text-navy" />
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </x-container>
            </section>
        @endif

        {{-- 04 Galeri: full-width photo strip, scroll-snap, focusable, arrow keys scroll it. --}}
        @if ($galleryPhotos !== [])
            <section data-section="gallery" aria-labelledby="b-galeri" x-data="yonBStrip" class="border-t border-ink bg-white">
                <div class="py-20 md:py-28">
                    <x-container class="flex flex-col gap-6 md:flex-row md:items-end md:justify-between">
                        <div>
                            <p class="{{ $kicker }}">04 — Galeri</p>
                            <h2 id="b-galeri" class="{{ $title }} mt-4">Galeri</h2>
                        </div>
                        <div class="flex items-center gap-6">
                            @if ($galleryUrl)
                                <a href="{{ $galleryUrl }}" class="{{ $arrowLink }}">
                                    Tüm galeri
                                    <x-icon name="arrow-right" class="size-4" />
                                </a>
                            @endif
                            <div x-cloak class="flex items-center gap-2">
                                <button type="button" aria-label="Fotoğraflarda geri" @click="previous" class="{{ $ctrl }}"><x-icon name="arrow-left" class="size-5" /></button>
                                <button type="button" aria-label="Fotoğraflarda ileri" @click="next" class="{{ $ctrl }}"><x-icon name="arrow-right" class="size-5" /></button>
                            </div>
                        </div>
                    </x-container>

                    <div x-ref="strip" tabindex="0" role="region" aria-label="Galeri fotoğrafları, yatay kaydırılır" class="scrollbar-fine mt-12 flex snap-x snap-mandatory gap-4 overflow-x-auto pr-gutter pb-6 pl-gutter scroll-pl-gutter focus-visible:-outline-offset-4 md:mt-16 md:gap-6">
                        @foreach ($galleryPhotos as $photo)
                            <figure class="shrink-0 snap-start {{ $stripWidths[$loop->index % 3] }}">
                                <div class="h-72 overflow-hidden bg-paper-deep md:h-96">
                                    <x-image :src="$photo['url']" :srcset="$photo['srcset']" sizes="(min-width: 768px) 450px, 290px" :alt="$photo['alt']" :redundant-with="$photo['galleryTitle']" class="size-full object-cover" />
                                </div>
                                <figcaption class="mt-3 line-clamp-2 text-sm text-ink-muted">{{ $photo['galleryTitle'] }}</figcaption>
                            </figure>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- 05 Başkan'dan Mesaj: a huge serif quote on paper, the opening mark in navy. --}}
        @if ($president !== null)
            <section data-section="president" aria-labelledby="b-baskan" class="border-t border-ink bg-paper">
                <x-container class="py-20 md:py-28">
                    <h2 id="b-baskan" class="{{ $kicker }} font-sans font-medium">05 — Başkan'dan Mesaj</h2>

                    <figure class="mt-8 md:mt-12">
                        <span aria-hidden="true" class="block font-serif text-mark font-semibold text-navy select-none">“</span>
                        <blockquote class="max-w-6xl">
                            <p class="font-serif text-quote font-normal tracking-tight text-ink">{{ $president['quote'] }}</p>
                        </blockquote>
                        <figcaption class="mt-12 flex items-center gap-5">
                            @if (filled($president['photoUrl']))
                                <x-image :src="$president['photoUrl']" :alt="$president['name']" :redundant-with="$president['name']" width="64" height="64" class="size-16 shrink-0 rounded-full border border-ink object-cover object-top" />
                            @endif
                            <div>
                                <p class="font-serif text-xl font-semibold text-ink">{{ $president['name'] }}</p>
                                <p class="text-base text-ink-muted">{{ $president['title'] }}</p>
                            </div>
                        </figcaption>
                    </figure>

                    @if ($president['url'])
                        <a href="{{ $president['url'] }}" class="{{ $arrowLink }} mt-6">
                            Mesajın tamamı
                            <x-icon name="arrow-right" class="size-4" />
                        </a>
                    @endif
                </x-container>
            </section>
        @endif

        {{-- 06 Değerli Mezunlarımız: portraits in three columns, the middle one set lower. --}}
        @if ($alumni !== [])
            <section data-section="alumni" aria-labelledby="b-mezunlar" class="border-t border-ink bg-white">
                <x-container class="py-20 md:py-28">
                    <div class="flex flex-col gap-6 md:flex-row md:items-end md:justify-between">
                        <div>
                            <p class="{{ $kicker }}">06 — Mezunlar</p>
                            <h2 id="b-mezunlar" class="{{ $title }} mt-4">Değerli Mezunlarımız</h2>
                        </div>
                        @if ($alumniUrl)
                            <a href="{{ $alumniUrl }}" class="{{ $arrowLink }}">
                                Tüm mezunlarımız
                                <x-icon name="arrow-right" class="size-4" />
                            </a>
                        @endif
                    </div>

                    <ul class="mt-12 grid grid-cols-2 gap-x-5 gap-y-12 md:mt-16 md:gap-x-8 lg:grid-cols-3">
                        @foreach ($alumni as $person)
                            <li class="lg:nth-[3n+2]:mt-16">
                                <figure>
                                    <div class="aspect-4/5 overflow-hidden bg-paper-deep">
                                        <x-image :src="$person['photoUrl']" :srcset="$person['photoSrcset']" sizes="(min-width: 1024px) 380px, 45vw" :alt="$person['photoAlt']" :redundant-with="$person['name']" class="size-full object-cover object-top" />
                                    </div>
                                    <figcaption class="mt-4 border-t border-ink pt-4">
                                        <p class="font-serif text-xl font-semibold tracking-tight text-ink">{{ $person['name'] }}</p>
                                        @if (filled($person['title']))
                                            <p class="mt-1 text-base text-ink-muted">{{ $person['title'] }}</p>
                                        @endif
                                    </figcaption>
                                </figure>
                            </li>
                        @endforeach
                    </ul>
                </x-container>
            </section>
        @endif

        {{-- 07 Etkinlikler: editorial rows, date, title, picture. --}}
        @if ($events !== [])
            <section data-section="events" aria-labelledby="b-etkinlikler" class="border-t border-ink bg-paper">
                <x-container class="py-20 md:py-28">
                    <div class="flex flex-col gap-6 md:flex-row md:items-end md:justify-between">
                        <div>
                            <p class="{{ $kicker }}">07 — Etkinlikler</p>
                            <h2 id="b-etkinlikler" class="{{ $title }} mt-4">Etkinlikler</h2>
                        </div>
                        @if ($eventsUrl)
                            <a href="{{ $eventsUrl }}" class="{{ $arrowLink }}">
                                Tüm etkinlikler
                                <x-icon name="arrow-right" class="size-4" />
                            </a>
                        @endif
                    </div>

                    <ol class="mt-12 border-b border-ink md:mt-16">
                        @foreach ($events as $event)
                            @php $start = \Illuminate\Support\Carbon::instance($event['startsAt'])->timezone('Europe/Istanbul'); @endphp
                            <li class="grid gap-6 border-t border-ink py-10 md:grid-cols-12 md:gap-10">
                                <p class="md:col-span-2">
                                    <time datetime="{{ $start->toDateString() }}" class="block">
                                        <span class="block font-serif text-figure font-normal tracking-display tabular-nums text-navy">{{ $start->format('d') }}</span>
                                        <span class="mt-1 block text-base font-medium text-ink">{{ $start->translatedFormat('F Y') }}</span>
                                    </time>
                                </p>
                                <div class="min-w-0 md:col-span-6">
                                    <p class="{{ $metaLine }}">{{ $event['upcoming'] ? 'Yaklaşan etkinlik' : 'Son etkinlik' }}</p>
                                    <h3 class="mt-3 font-serif text-3xl font-semibold tracking-display break-words text-ink">{{ $event['title'] }}</h3>
                                    @if (filled($event['location']))
                                        <p class="mt-4 text-base text-ink-muted">{{ $event['location'] }}</p>
                                    @endif
                                </div>
                                @if (filled($event['imageUrl']))
                                    <div class="aspect-4/3 self-start overflow-hidden bg-paper-deep md:col-span-4">
                                        <x-image :src="$event['imageUrl']" :srcset="$event['imageSrcset']" sizes="(min-width: 768px) 400px, 100vw" :alt="$event['imageAlt']" :redundant-with="$event['title']" class="size-full object-cover" />
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </x-container>
            </section>
        @endif

        {{-- Kamu yararı: a typographic strip between hairlines. --}}
        @if (filled($publicBenefitText))
            <section data-section="public_benefit" aria-labelledby="b-kamu" class="border-t border-ink bg-paper-deep">
                <x-container class="grid gap-8 py-16 md:py-24 lg:grid-cols-12 lg:gap-12">
                    <h2 id="b-kamu" class="font-sans text-sm font-medium text-ink-muted lg:col-span-3">Kamu yararına çalışan dernek</h2>
                    <p class="font-serif text-2xl font-normal tracking-tight text-ink md:text-3xl lg:col-span-9">{{ $publicBenefitText }}</p>
                </x-container>
            </section>
        @endif

        {{-- Üyelik bandı: navy, one large line, one button. --}}
        <section data-section="membership_band" aria-labelledby="b-uyelik" data-surface="dark" class="border-t border-ink bg-navy text-white">
            <x-container class="flex flex-col gap-10 py-20 md:py-28 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-4xl">
                    <h2 id="b-uyelik" class="font-serif text-h2 font-semibold tracking-display text-white">Aramıza katılın</h2>
                    <p class="mt-6 max-w-2xl text-base text-navy-pale md:text-lg">MÜMDER'e üye olun, mezunlar topluluğunun bir parçası olun.</p>
                </div>
                <x-button variant="light" size="lg" href="/uye-ol" class="self-start">
                    Üye Ol
                    <x-icon name="arrow-right" class="size-5" />
                </x-button>
            </x-container>
        </section>
    </main>

    {{-- Footer: ink ground, columns, the huge MÜMDER signature at the bottom. --}}
    <footer data-surface="dark" class="overflow-hidden bg-ink text-white">
        <x-container class="pt-16 md:pt-24">
            <div @class(['grid gap-12 md:grid-cols-2', 'lg:grid-cols-4' => $footerTotal >= 4, 'lg:grid-cols-3' => $footerTotal === 3])>
                <div class="min-w-0">
                    <p class="font-serif text-xl font-semibold break-words text-white">{{ $general->org_full_name }}</p>
                    <address class="mt-4 text-base break-words whitespace-pre-line text-navy-pale not-italic">{{ $general->address }}</address>
                </div>

                @foreach ($footerColumns as $column)
                    <nav aria-labelledby="b-footer-{{ $loop->index }}" class="min-w-0 lg:col-span-1">
                        <h2 id="b-footer-{{ $loop->index }}" class="font-sans text-sm font-medium text-navy-pale">{{ $column->label }}</h2>
                        <ul class="mt-4">
                            @foreach ($column->children as $item)
                                <li>
                                    @if (filled($item->url))
                                        <a href="{{ $item->url }}" class="{{ $footerLink }}">{{ $item->label }}</a>
                                    @else
                                        <span class="inline-flex min-h-11 items-center text-base text-navy-pale">{{ $item->label }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </nav>
                @endforeach

                @if ($phone !== '' || $email !== '' || $accounts->isNotEmpty())
                    <div class="min-w-0">
                        <h2 class="font-sans text-sm font-medium text-navy-pale">İletişim</h2>
                        <ul class="mt-4">
                            @if ($phone !== '')
                                <li><a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" class="{{ $footerLink }}">{{ $phone }}</a></li>
                            @endif
                            @if ($email !== '')
                                <li><a href="mailto:{{ $email }}" class="{{ $footerLink }} break-all">{{ $email }}</a></li>
                            @endif
                        </ul>

                        @if ($accounts->isNotEmpty())
                            <ul class="-ml-2.5 mt-3 flex flex-wrap gap-1">
                                @foreach ($accounts as $account)
                                    <li>
                                        <a href="{{ $account['url'] }}" rel="noopener" aria-label="{{ $account['label'] }}" class="inline-flex size-11 items-center justify-center rounded-sm text-navy-pale transition-colors duration-150 hover:bg-white hover:text-ink">
                                            <x-icon :name="$account['icon']" class="size-6" />
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endif
            </div>

            <p aria-hidden="true" class="mt-16 -ml-2 font-serif text-giant font-semibold tracking-display whitespace-nowrap text-navy-soft select-none md:mt-24">MÜMDER</p>

            <div class="flex flex-col gap-4 border-t border-white/30 py-6 text-sm md:flex-row md:items-center md:justify-between md:gap-8">
                <p class="text-navy-pale">© {{ now('Europe/Istanbul')->year }} {{ $footer->copyright_holder }}@if (filled($footer->footer_text)) · {{ $footer->footer_text }}@endif</p>

                @if ($footerFlat->isNotEmpty())
                    <nav aria-label="Yasal bağlantılar">
                        <ul class="flex flex-wrap gap-x-6">
                            @foreach ($footerFlat as $item)
                                <li>
                                    @if (filled($item->url))
                                        <a href="{{ $item->url }}" class="{{ $footerLink }} text-sm">{{ $item->label }}</a>
                                    @else
                                        <span class="inline-flex min-h-11 items-center text-navy-pale">{{ $item->label }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </nav>
                @endif
            </div>
        </x-container>
    </footer>
</body>
</html>
