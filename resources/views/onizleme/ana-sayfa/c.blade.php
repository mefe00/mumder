{{--
    Home page, direction C "Canlı Topluluk" (local preview): a warm, photo-led community site with the soft, tactile finish
    of a modern product site, at corporate restraint. Big corners, pill buttons, soft navy shadows, section grounds that
    change between white, ice blue and navy. Tokens: resources/css/onizleme/ana-sayfa-c.css. Behaviour: the existing
    `slider`, `disclosure` and `mobileMenu` Alpine components (their x-ref / x-bind contracts are kept) and yon-c-dots.js.

    Variables: see App\Http\Controllers\OnizlemeController::anaSayfa.
--}}
@php
    $on = fn (string $key): bool => $sections[$key] ?? false;
    $currentPath = request()->path();
    $orgName = 'Marmara Üniversitesi Mezun ve Mensupları Derneği';

    // Setting values still holding a "{{PLACEHOLDER}}" are not printed.
    $real = fn (?string $value): ?string => filled($value) && ! str_contains((string) $value, '{{') ? trim($value) : null;

    $buttons = $headerMenu->filter(fn ($node) => $node->isButton)->values();
    $links = $headerMenu->reject(fn ($node) => $node->isButton)->values();
    $primary = $buttons->first(fn ($node) => $node->buttonStyle === \App\Enums\ButtonStyle::Solid);

    // Pill buttons: one shape, three looks.
    $pill = 'inline-flex min-h-12 items-center justify-center gap-2 rounded-full px-7 text-base font-semibold whitespace-nowrap transition duration-200';
    $pillSolid = $pill.' bg-navy text-white hover:bg-navy-dark hover:shadow-lift motion-safe:hover:-translate-y-0.5';
    $pillLight = $pill.' bg-white text-navy hover:bg-ice-deep motion-safe:hover:-translate-y-0.5';
    $pillOutline = $pill.' border-2 border-navy text-navy hover:bg-navy hover:text-white motion-safe:hover:-translate-y-0.5';
    $pillOutlineLight = $pill.' border-2 border-white text-white hover:bg-white hover:text-navy motion-safe:hover:-translate-y-0.5';

    $h2 = 'font-serif text-3xl tracking-tight text-navy';
    $sectionHead = 'mb-10 flex flex-col gap-5 md:mb-14 md:flex-row md:items-end md:justify-between';
    $wrap = 'mx-auto w-full max-w-wide px-4 md:px-6';

    $day = fn ($date) => $date === null ? null : \Illuminate\Support\Carbon::instance($date)->timezone('Europe/Istanbul');

    $hasSlides = $on('slider') && $slides->isNotEmpty();
    $slideCount = $slides->count();

    // The small card next to the hero: the next event, else the latest past one, else the latest post.
    $event = $events[0] ?? null;
    $spot = null;
    if ($event !== null) {
        $spot = [
            'label' => $event['upcoming'] ? 'Yaklaşan etkinlik' : 'Son etkinlik',
            'title' => $event['title'],
            'date' => $day($event['startsAt']),
            'place' => $event['location'],
            'src' => $event['imageUrl'],
            'srcset' => $event['imageSrcset'],
            'alt' => $event['imageAlt'],
            'href' => '/faaliyetler/etkinlikler',
            'cta' => 'Tüm etkinlikler',
        ];
    } elseif ($latestPosts->isNotEmpty()) {
        $post = $latestPosts->first();
        $spot = [
            'label' => 'Son haber',
            'title' => $post->title,
            'date' => $day($post->published_at),
            'place' => null,
            'src' => $post->coverUrl('960'),
            'srcset' => $post->coverSrcset(),
            'alt' => (string) $post->cover_alt,
            'href' => $post->url(),
            'cta' => 'Haberi oku',
        ];
    }

    $quick = [
        ['label' => 'Burs', 'href' => '/burs'],
        ['label' => 'Üye Ol', 'href' => '/uye-ol'],
        ['label' => 'Etkinlikler', 'href' => '/faaliyetler/etkinlikler'],
        ['label' => 'Destek Ol', 'href' => '/destek-ol'],
    ];

    // Sayılarla MÜMDER: real figures, else four marked placeholders.
    $statsAreSample = $stats === [];
    $statCards = $statsAreSample
        ? array_map(fn () => ['label' => 'Rakam girilecek', 'value' => '—'], range(1, 4))
        : array_map(fn (array $stat) => ['label' => $stat['label'], 'value' => $stat['value'].($stat['suffix'] ?? '')], $stats);

    $newsPosts = $latestPosts->take(5)->values();

    // Bento positions for the first eight gallery photos.
    $bento = ['col-span-2 row-span-2', '', '', '', '', '', 'col-span-2', ''];
    $collage = array_slice($galleryPhotos, 0, 8);
    $bandPhotos = array_slice($galleryPhotos, 8, 3);

    $tones = ['bg-tone-1', 'bg-tone-2', 'bg-tone-3', 'bg-tone-4', 'bg-tone-5', 'bg-tone-6', 'bg-tone-7', 'bg-tone-8'];

    // Footer.
    $footerOrg = $real($general->org_full_name) ?? $orgName;
    $footerAddress = $real($general->address);
    $phone = $real($general->phone);
    $email = $real($general->email);
    $socialNames = ['instagram' => 'Instagram', 'facebook' => 'Facebook', 'linkedin' => 'LinkedIn', 'x' => 'X', 'youtube' => 'YouTube', 'nsosyal' => 'NSosyal'];
    $accounts = collect($socialNames)
        ->map(fn ($name, $key) => ['icon' => $key, 'label' => 'MÜMDER '.$name, 'url' => trim((string) $social->{$key})])
        ->filter(fn ($account) => preg_match('/^https?:\/\/[^\s<>"]+$/i', $account['url']) === 1);
    $footerColumns = $footerMenu->filter(fn ($node) => $node->children->isNotEmpty())->values();
    $footerFlat = $footerMenu->filter(fn ($node) => $node->children->isEmpty())->values();
    $footerTotal = 1 + $footerColumns->count() + ($phone || $email || $accounts->isNotEmpty() ? 1 : 0);
    $footerGrid = match (true) {
        $footerTotal <= 2 => 'lg:grid-cols-2',
        $footerTotal === 3 => 'lg:grid-cols-3',
        default => 'lg:grid-cols-4',
    };
    $footerLink = 'inline-flex min-h-11 min-w-11 items-center break-words text-ice-deep underline decoration-transparent decoration-2 underline-offset-4 transition-colors duration-200 hover:text-white hover:decoration-current';
@endphp
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Yön C · Ana sayfa | MÜMDER</title>
    @vite(['resources/css/onizleme/ana-sayfa-c.css', 'resources/js/site.js'])
</head>
<body class="bg-ice-soft">
    <a href="#icerik" class="sr-only rounded-full bg-navy px-5 py-3 font-semibold text-white focus:not-sr-only focus:absolute focus:top-4 focus:left-4 focus:z-50">İçeriğe atla</a>

    {{-- Floating header bar: white, rounded, shadowed, inset from the edges and 12 px from the top; it stays while the page scrolls. --}}
    <header class="sticky top-3 z-40 mx-auto mt-3 w-full max-w-wide px-4 md:px-6">
        <div class="relative flex h-16 items-center justify-between gap-2 rounded-full bg-white pr-2 pl-5 shadow-bar sm:gap-4 md:pl-7 lg:h-20 lg:gap-2 lg:pr-3 lg:pl-6 xl:gap-4 xl:pl-7">
            {{-- The smaller logo up to 1280 px keeps the menu and both pills in one row at 1024 px. --}}
            <div class="shrink-0 xl:hidden"><x-logo tone="dark" class="min-h-11" /></div>
            <div class="hidden shrink-0 xl:block"><x-logo tone="dark" size="lg" class="min-h-11" /></div>

            <nav aria-label="Ana menü" class="hidden h-full min-w-0 lg:block">
                <ul class="flex h-full items-center gap-0.5 xl:gap-1">
                    @foreach ($links as $node)
                        @php
                            $panelId = 'ust-menu-panel-'.$loop->iteration;
                            $isMega = $node->children->contains(fn ($child) => $child->children->isNotEmpty());
                            $current = $node->containsCurrent($currentPath);
                            $tag = $node->url ? 'a' : 'span';
                            $itemClass = 'inline-flex min-h-11 items-center gap-1 rounded-full px-2 text-sm font-semibold whitespace-nowrap transition-colors duration-200 hover:bg-ice hover:text-navy xl:px-4 xl:text-menu';
                            $ownLink = filled($node->url) && ! $node->children->contains(fn ($child) => $child->url === $node->url);
                        @endphp

                        @if ($node->children->isEmpty())
                            <li class="flex">
                                <{{ $tag }}
                                    @if ($node->url) href="{{ $node->url }}" @endif
                                    @if ($current) aria-current="page" @endif
                                    @class([$itemClass, 'bg-ice text-navy' => $current, 'text-ink' => ! $current])
                                >{{ $node->label }}</{{ $tag }}>
                            </li>
                        @else
                            <li x-data="disclosure" x-bind="root" @class(['flex', 'relative' => ! $isMega])>
                                <button
                                    type="button"
                                    x-ref="trigger"
                                    x-bind="trigger"
                                    aria-expanded="false"
                                    aria-controls="{{ $panelId }}"
                                    @class(['group', $itemClass, 'bg-ice text-navy' => $current, 'text-ink' => ! $current])
                                >
                                    {{ $node->label }}
                                    <x-icon name="chevron-down" class="size-4 transition-transform duration-200 group-aria-expanded:rotate-180" />
                                </button>

                                <div
                                    id="{{ $panelId }}"
                                    x-bind="panel"
                                    x-cloak
                                    @class([
                                        'absolute top-full z-50 pt-3',
                                        'right-0 left-0' => $isMega,
                                        'left-0 w-72' => ! $isMega,
                                    ])
                                >
                                    <div class="rounded-card bg-white p-5 shadow-lift lg:p-6">
                                        @if ($isMega)
                                            <div class="columns-3 gap-8">
                                                @foreach ($node->children as $child)
                                                    @php $childTag = $child->url ? 'a' : 'span'; @endphp
                                                    <div class="mb-4 break-inside-avoid">
                                                        <p class="font-serif text-base font-semibold text-navy">
                                                            <{{ $childTag }}
                                                                @if ($child->url) href="{{ $child->url }}" @endif
                                                                @if ($child->isCurrent($currentPath)) aria-current="page" @endif
                                                                class="flex min-h-11 items-center underline decoration-transparent decoration-2 underline-offset-4 transition-colors duration-200 hover:decoration-current"
                                                            >{{ $child->label }}</{{ $childTag }}>
                                                        </p>
                                                        @if ($child->children->isNotEmpty())
                                                            <ul>
                                                                @foreach ($child->children as $grandchild)
                                                                    @php $grandTag = $grandchild->url ? 'a' : 'span'; @endphp
                                                                    <li>
                                                                        <{{ $grandTag }}
                                                                            @if ($grandchild->url) href="{{ $grandchild->url }}" @endif
                                                                            @if ($grandchild->isCurrent($currentPath)) aria-current="page" @endif
                                                                            class="flex min-h-11 items-center rounded-full px-3 text-base text-ink transition-colors duration-200 hover:bg-ice hover:text-navy"
                                                                        >{{ $grandchild->label }}</{{ $grandTag }}>
                                                                    </li>
                                                                @endforeach
                                                            </ul>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <ul>
                                                @if ($ownLink)
                                                    <li>
                                                        <a href="{{ $node->url }}" class="flex min-h-11 items-center gap-1 rounded-full px-4 text-base font-semibold text-navy transition-colors duration-200 hover:bg-ice">
                                                            {{ $node->label }} sayfası
                                                            <x-icon name="arrow-right" class="size-4" />
                                                        </a>
                                                    </li>
                                                @endif
                                                @foreach ($node->children as $child)
                                                    @php $childTag = $child->url ? 'a' : 'span'; @endphp
                                                    <li>
                                                        <{{ $childTag }}
                                                            @if ($child->url) href="{{ $child->url }}" @endif
                                                            @if ($child->isCurrent($currentPath)) aria-current="page" @endif
                                                            class="flex min-h-11 items-center rounded-full px-4 text-base text-ink transition-colors duration-200 hover:bg-ice hover:text-navy"
                                                        >{{ $child->label }}</{{ $childTag }}>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </div>
                                </div>
                            </li>
                        @endif
                    @endforeach
                </ul>
            </nav>

            <div class="hidden shrink-0 items-center gap-2 lg:flex">
                @foreach ($buttons as $node)
                    @php $solid = $node->buttonStyle === \App\Enums\ButtonStyle::Solid; @endphp
                    @if ($node->url)
                        <a href="{{ $node->url }}" class="{{ $solid ? $pillSolid : $pillOutline }} min-h-11! px-4! xl:px-6!">{{ $node->label }}</a>
                    @endif
                @endforeach
            </div>

            {{-- Below 1024 px: "Menü" opens a full-screen drawer (mobileMenu: focus trap, Esc, focus return). --}}
            <div x-data="mobileMenu" class="flex shrink-0 items-center gap-2 lg:hidden">
                <button type="button" x-ref="opener" x-bind="opener" aria-expanded="false" aria-controls="mobil-menu" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-full border-2 border-navy px-3 text-base font-semibold text-navy transition-colors duration-200 hover:bg-navy hover:text-white sm:px-5">
                    <x-icon name="menu" />
                    <span class="max-[30rem]:sr-only">Menü</span>
                </button>

                @if ($primary && $primary->url)
                    <a href="{{ $primary->url }}" class="inline-flex min-h-11 items-center justify-center rounded-full bg-navy px-4 text-base font-semibold whitespace-nowrap text-white transition-colors duration-200 hover:bg-navy-dark sm:px-5">{{ $primary->label }}</a>
                @endif

                <div id="mobil-menu" x-ref="drawer" x-bind="drawer" x-cloak role="dialog" aria-modal="true" aria-label="Menü" class="fixed inset-0 z-50 overflow-y-auto overscroll-contain bg-ice-soft">
                    <div class="mx-auto flex min-h-full max-w-content flex-col px-4 md:px-6">
                        <div class="flex h-20 shrink-0 items-center justify-between gap-4">
                            <x-logo tone="dark" />
                            <button type="button" x-ref="close" x-bind="closer" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-full border-2 border-navy px-5 text-base font-semibold text-navy transition-colors duration-200 hover:bg-navy hover:text-white">
                                <x-icon name="close" />
                                Kapat
                            </button>
                        </div>

                        <nav aria-label="Mobil menü" class="rounded-card bg-white p-2 shadow-soft">
                            <ul class="divide-y divide-ice-deep">
                                @foreach ($links as $node)
                                    @php
                                        $tag = $node->url ? 'a' : 'span';
                                        $ownLink = filled($node->url) && ! $node->children->contains(fn ($child) => $child->url === $node->url);
                                    @endphp
                                    <li>
                                        @if ($node->children->isEmpty())
                                            <{{ $tag }} @if ($node->url) href="{{ $node->url }}" @endif @if ($node->isCurrent($currentPath)) aria-current="page" @endif class="flex min-h-14 items-center px-4 font-serif text-lg font-semibold text-navy">{{ $node->label }}</{{ $tag }}>
                                        @else
                                            <details class="group" @if ($node->containsCurrent($currentPath)) open @endif>
                                                <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 px-4 font-serif text-lg font-semibold text-navy [&::-webkit-details-marker]:hidden">
                                                    {{ $node->label }}
                                                    <x-icon name="chevron-down" class="size-5 shrink-0 transition-transform duration-200 group-open:rotate-180" />
                                                </summary>
                                                <ul class="space-y-1 px-4 pb-4">
                                                    @if ($ownLink)
                                                        <li><a href="{{ $node->url }}" class="flex min-h-11 items-center gap-1 text-base font-semibold text-navy underline underline-offset-4">{{ $node->label }} sayfası <x-icon name="arrow-right" class="size-4" /></a></li>
                                                    @endif
                                                    @foreach ($node->children as $child)
                                                        @php $childTag = $child->url ? 'a' : 'span'; @endphp
                                                        <li>
                                                            <{{ $childTag }} @if ($child->url) href="{{ $child->url }}" @endif @if ($child->isCurrent($currentPath)) aria-current="page" @endif class="flex min-h-11 items-center text-base font-semibold text-ink">{{ $child->label }}</{{ $childTag }}>
                                                            @if ($child->children->isNotEmpty())
                                                                <ul class="ml-1 border-l-2 border-ice-deep pl-4">
                                                                    @foreach ($child->children as $grandchild)
                                                                        @php $grandTag = $grandchild->url ? 'a' : 'span'; @endphp
                                                                        <li><{{ $grandTag }} @if ($grandchild->url) href="{{ $grandchild->url }}" @endif @if ($grandchild->isCurrent($currentPath)) aria-current="page" @endif class="flex min-h-11 items-center text-base text-ink">{{ $grandchild->label }}</{{ $grandTag }}></li>
                                                                    @endforeach
                                                                </ul>
                                                            @endif
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </details>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </nav>

                        <div class="mt-auto flex flex-col gap-3 pt-8 pb-8 sm:flex-row">
                            @foreach ($buttons as $node)
                                @if ($node->url)
                                    <a href="{{ $node->url }}" class="{{ $node->buttonStyle === \App\Enums\ButtonStyle::Solid ? $pillSolid : $pillOutline }} w-full sm:flex-1">{{ $node->label }}</a>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main id="icerik" tabindex="-1" class="focus:outline-none">
        <h1 class="sr-only">{{ $orgName }}</h1>

        {{-- Hero: an inset photo card with a rounded corner, the headline bottom left and the round controls bottom right; next to it a small event card. --}}
        @if ($hasSlides || $spot)
            <section data-section="slider" aria-label="Öne çıkanlar" class="glow-hero pt-4 pb-12 md:pt-5 md:pb-16">
                <div class="{{ $wrap }}">
                    <div class="grid gap-4 md:gap-6 xl:grid-cols-4">
                        @if ($hasSlides)
                            <div @class(['xl:col-span-3' => $spot])>
                                <section
                                    @if ($slideCount > 1) x-data="slider" x-bind="region" @endif
                                    aria-roledescription="carousel"
                                    aria-label="Öne çıkan haberler"
                                    data-surface="dark"
                                    class="relative h-hero overflow-hidden rounded-panel bg-navy-dark text-white shadow-soft"
                                >
                                    <div @if ($slideCount > 1) :aria-live="live" @endif aria-live="off" class="size-full">
                                        @foreach ($slides as $post)
                                            @php $date = $day($post->published_at); @endphp
                                            <div
                                                data-slide
                                                role="group"
                                                aria-roledescription="slide"
                                                aria-label="{{ $loop->iteration }} / {{ $slideCount }}"
                                                @if (! $loop->first) hidden @endif
                                                class="group absolute inset-0"
                                            >
                                                <div class="absolute inset-0 overflow-hidden">
                                                    <x-image
                                                        :src="$post->coverUrl('1440')"
                                                        :srcset="$post->coverSrcset()"
                                                        sizes="(min-width: 80rem) 75vw, 100vw"
                                                        :alt="(string) $post->cover_alt"
                                                        :redundant-with="$post->title"
                                                        :eager="$loop->first"
                                                        class="size-full object-cover transition-transform duration-300 motion-safe:group-hover:scale-105"
                                                    />
                                                </div>
                                                <div aria-hidden="true" class="shade-hero absolute inset-0"></div>

                                                {{-- Keyboard focus on the slide link: a white line with a navy-dark outline, visible on any photograph. --}}
                                                <div aria-hidden="true" class="pointer-events-none absolute inset-3 rounded-card border-2 border-white opacity-0 outline-2 outline-navy-dark transition-opacity duration-200 group-has-focus-visible:opacity-100"></div>

                                                <div class="relative z-10 flex h-full flex-col justify-end p-6 pb-24 md:p-10 md:pb-28 xl:pb-10">
                                                    <div class="max-w-3xl min-w-0">
                                                        @if ($date)
                                                            <p><span class="inline-block rounded-full bg-white px-4 py-1 text-sm font-semibold text-navy"><time datetime="{{ $date->toDateString() }}">{{ $date->translatedFormat('j F Y') }}</time></span></p>
                                                        @endif

                                                        <h2 class="mt-4 line-clamp-3 font-serif text-3xl font-semibold tracking-tight break-words text-white xl:text-4xl">
                                                            <a href="{{ $post->url() }}" class="after:absolute after:inset-0 focus-visible:outline-none">{{ $post->title }}</a>
                                                        </h2>

                                                        @if (filled($post->excerptText()))
                                                            <p class="mt-4 hidden max-w-2xl line-clamp-2 text-lg text-white md:block">{{ $post->excerptText() }}</p>
                                                        @endif

                                                        <span aria-hidden="true" class="mt-6 inline-flex min-h-12 items-center justify-center gap-2 rounded-full bg-white px-7 text-base font-semibold text-navy transition-colors duration-200 group-hover:bg-ice-deep">
                                                            Haberi oku
                                                            <x-icon name="arrow-right" class="size-5" />
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>

                                    @if ($slideCount > 1)
                                        {{-- Hidden until Alpine has started: without scripts these buttons would do nothing. --}}
                                        <div x-cloak class="pointer-events-none absolute inset-x-5 bottom-5 z-10 flex items-center justify-between gap-3 md:inset-x-10 md:bottom-8 xl:justify-end xl:bottom-10">
                                            <p x-text="counter" class="pointer-events-none rounded-full bg-navy-dark px-4 py-1 text-sm font-semibold text-white tabular-nums md:hidden">1 / {{ $slideCount }}</p>
                                            <ul class="pointer-events-auto hidden items-center md:flex" aria-label="Haber seçimi">
                                                @foreach ($slides as $post)
                                                    <li>
                                                        <button type="button" x-data="yonCDot" x-bind="dot" data-position="{{ $loop->index }}" aria-current="{{ $loop->first ? 'true' : 'false' }}" aria-label="{{ $loop->iteration }}. habere git" class="group/dot flex h-11 w-11 items-center justify-center">
                                                            <span class="block h-2.5 w-2.5 rounded-full bg-white/55 transition-all duration-200 group-hover/dot:bg-white group-data-[active=true]/dot:w-7 group-data-[active=true]/dot:bg-white"></span>
                                                        </button>
                                                    </li>
                                                @endforeach
                                            </ul>

                                            <div class="pointer-events-auto flex items-center gap-2 xl:ml-4">
                                                <button type="button" aria-label="Önceki slayt" @click="prev" class="inline-flex size-12 items-center justify-center rounded-full bg-white text-navy transition duration-200 hover:bg-ice-deep motion-safe:hover:-translate-y-0.5">
                                                    <x-icon name="arrow-left" class="size-5" />
                                                </button>
                                                <button type="button" aria-label="Sonraki slayt" @click="next" class="inline-flex size-12 items-center justify-center rounded-full bg-white text-navy transition duration-200 hover:bg-ice-deep motion-safe:hover:-translate-y-0.5">
                                                    <x-icon name="arrow-right" class="size-5" />
                                                </button>
                                                <button type="button" x-show="canAutoplay" :aria-label="toggleLabel" aria-label="Durdur" @click="toggle" class="inline-flex size-12 items-center justify-center rounded-full border-2 border-white bg-navy-dark text-white transition-colors duration-200 hover:bg-white hover:text-navy">
                                                    <span x-show="playing"><x-icon name="pause" class="size-4" /></span>
                                                    <span x-show="stopped" x-cloak><x-icon name="play" class="size-4" /></span>
                                                </button>
                                            </div>
                                        </div>
                                    @endif
                                </section>
                            </div>
                        @endif

                        @if ($spot)
                            <aside aria-labelledby="one-cikan-kart-baslik" @class(['group relative flex flex-col overflow-hidden rounded-panel bg-white shadow-soft transition duration-300 motion-safe:hover:-translate-y-1 hover:shadow-lift md:flex-row xl:flex-col', 'xl:col-span-4' => ! $hasSlides])>
                                @if (filled($spot['src']))
                                    <div class="aspect-4/3 shrink-0 overflow-hidden bg-ice-deep md:aspect-auto md:w-2/5 xl:min-h-0 xl:w-full xl:flex-1">
                                        <x-image :src="$spot['src']" :srcset="$spot['srcset']" sizes="(min-width: 80rem) 25vw, (min-width: 48rem) 40vw, 100vw" :alt="$spot['alt']" :redundant-with="$spot['title']" class="size-full object-cover object-top transition-transform duration-300 motion-safe:group-hover:scale-105" />
                                    </div>
                                @endif

                                <div class="flex flex-col gap-3 p-6 md:flex-1 xl:flex-none">
                                    <p><span class="inline-block rounded-full bg-ice-deep px-4 py-1 text-sm font-semibold text-navy">{{ $spot['label'] }}</span></p>
                                    <h2 id="one-cikan-kart-baslik" class="font-serif text-xl font-semibold break-words text-navy">
                                        <a href="{{ $spot['href'] }}" class="after:absolute after:inset-0 focus-visible:outline-none">{{ $spot['title'] }}</a>
                                    </h2>
                                    @if ($spot['date'])
                                        <p class="text-base text-ink-muted"><time datetime="{{ $spot['date']->toDateString() }}">{{ $spot['date']->translatedFormat('j F Y') }}</time>@if (filled($spot['place'])), {{ $spot['place'] }}@endif</p>
                                    @endif
                                    <span aria-hidden="true" class="mt-auto inline-flex items-center gap-2 pt-2 text-base font-semibold text-navy">
                                        {{ $spot['cta'] }}
                                        <x-icon name="arrow-right" class="size-4 transition-transform duration-200 group-hover:translate-x-1" />
                                    </span>
                                </div>
                                <div aria-hidden="true" class="pointer-events-none absolute inset-0 rounded-panel outline-2 outline-offset-0 outline-transparent group-has-focus-visible:outline-navy"></div>
                            </aside>
                        @endif
                    </div>

                    {{-- Quick access: four pills on an ice-blue ground. --}}
                    <nav aria-label="Hızlı erişim" class="mt-6 md:mt-8">
                        <ul class="grid gap-3 sm:grid-cols-2 md:gap-4 lg:grid-cols-4">
                            @foreach ($quick as $item)
                                <li>
                                    <a href="{{ $item['href'] }}" class="group flex min-h-20 items-center justify-between gap-3 rounded-full bg-ice-deep py-3 pr-4 pl-8 font-serif text-xl font-semibold text-navy transition duration-200 hover:bg-navy hover:text-white hover:shadow-lift motion-safe:hover:-translate-y-1">
                                        {{ $item['label'] }}
                                        <span aria-hidden="true" class="flex size-12 shrink-0 items-center justify-center rounded-full bg-white text-navy transition-transform duration-200 group-hover:translate-x-1">
                                            <x-icon name="arrow-right" class="size-5" />
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </nav>
                </div>
            </section>
        @endif

        {{-- Sayılarla MÜMDER: four white round cards on an ice-blue ground; placeholders (marked "Örnek") until real figures exist. --}}
        @if ($on('stats'))
            <section data-section="stats" aria-labelledby="sayilarla-baslik" class="glow-white bg-ice-deep py-16 md:py-24">
                <div class="{{ $wrap }}">
                    <div class="mb-10 flex flex-wrap items-center gap-4 md:mb-14">
                        <h2 id="sayilarla-baslik" class="{{ $h2 }}">Sayılarla MÜMDER</h2>
                        @if ($statsAreSample)
                            <span class="inline-block rounded-full bg-white px-4 py-1 text-sm font-semibold text-navy">Örnek</span>
                        @endif
                    </div>

                    <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:gap-6 lg:grid-cols-4">
                        @foreach ($statCards as $stat)
                            <div class="flex min-w-0 flex-col-reverse justify-end gap-3 rounded-card bg-white p-7 shadow-soft transition duration-300 motion-safe:hover:-translate-y-1 hover:shadow-lift md:p-8">
                                <dt class="text-base font-semibold text-ink-muted">{{ $stat['label'] }}</dt>
                                <dd class="font-serif text-4xl font-semibold tracking-tight break-words text-navy"><span @if ($statsAreSample) aria-hidden="true" @endif>{{ $stat['value'] }}</span></dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            </section>
        @endif

        {{-- Son Haberler: a big photo card first (two columns wide), then 4:3 cards; the date is a pill. --}}
        @if ($on('latest_news') && $newsPosts->isNotEmpty())
            <section data-section="latest_news" aria-labelledby="son-haberler-baslik" class="bg-white py-16 md:py-24">
                <div class="{{ $wrap }}">
                    <div class="{{ $sectionHead }}">
                        <h2 id="son-haberler-baslik" class="{{ $h2 }}">Son Haberler</h2>
                        <a href="/medya/haberler" class="{{ $pillOutline }} self-start md:self-auto">
                            Tüm haberler
                            <x-icon name="arrow-right" class="size-5" />
                        </a>
                    </div>

                    <ul class="grid gap-4 md:grid-cols-2 md:gap-6 lg:grid-cols-3">
                        @foreach ($newsPosts as $post)
                            @php $date = $day($post->published_at); @endphp
                            @if ($loop->first)
                                <li class="md:col-span-2">
                                    <article class="group relative flex h-full min-h-96 overflow-hidden rounded-card bg-navy-dark shadow-soft transition duration-300 motion-safe:hover:-translate-y-1 hover:shadow-lift" data-surface="dark">
                                        <div class="absolute inset-0 overflow-hidden">
                                            <x-image :src="$post->coverUrl('1440')" :srcset="$post->coverSrcset()" sizes="(min-width: 64rem) 66vw, 100vw" :alt="(string) $post->cover_alt" :redundant-with="$post->title" class="size-full object-cover transition-transform duration-300 motion-safe:group-hover:scale-105" />
                                        </div>
                                        <div aria-hidden="true" class="shade-card absolute inset-0"></div>
                                        <div class="relative mt-auto w-full p-6 md:p-10">
                                            @if ($date)
                                                <p><span class="inline-block rounded-full bg-white px-4 py-1 text-sm font-semibold text-navy"><time datetime="{{ $date->toDateString() }}">{{ $date->translatedFormat('j F Y') }}</time></span></p>
                                            @endif
                                            <h3 class="mt-4 line-clamp-3 font-serif text-2xl font-semibold tracking-tight break-words text-white">
                                                <a href="{{ $post->url() }}" class="after:absolute after:inset-0 focus-visible:outline-none">{{ $post->title }}</a>
                                            </h3>
                                            @if (filled($post->excerptText()))
                                                <p class="mt-3 hidden max-w-2xl line-clamp-2 text-base text-white md:block">{{ $post->excerptText() }}</p>
                                            @endif
                                        </div>
                                        <div aria-hidden="true" class="pointer-events-none absolute inset-3 rounded-tile border-2 border-white opacity-0 outline-2 outline-navy-dark transition-opacity duration-200 group-has-focus-visible:opacity-100"></div>
                                    </article>
                                </li>
                            @else
                                <li>
                                    <article class="group relative flex h-full flex-col overflow-hidden rounded-card bg-ice-soft shadow-soft transition duration-300 motion-safe:hover:-translate-y-1 hover:shadow-lift">
                                        <div class="aspect-4/3 overflow-hidden bg-ice-deep">
                                            <x-image :src="$post->coverUrl('960')" :srcset="$post->coverSrcset()" sizes="(min-width: 64rem) 33vw, (min-width: 48rem) 50vw, 100vw" :alt="(string) $post->cover_alt" :redundant-with="$post->title" class="size-full object-cover transition-transform duration-300 motion-safe:group-hover:scale-105" />
                                        </div>
                                        <div class="flex flex-1 flex-col gap-3 p-6">
                                            @if ($date)
                                                <p><span class="inline-block rounded-full bg-ice-deep px-4 py-1 text-sm font-semibold text-navy"><time datetime="{{ $date->toDateString() }}">{{ $date->translatedFormat('j F Y') }}</time></span></p>
                                            @endif
                                            <h3 class="line-clamp-3 font-serif text-xl font-semibold break-words text-navy">
                                                <a href="{{ $post->url() }}" class="after:absolute after:inset-0 focus-visible:outline-none">{{ $post->title }}</a>
                                            </h3>
                                        </div>
                                        <div aria-hidden="true" class="pointer-events-none absolute inset-0 rounded-card outline-2 outline-offset-0 outline-transparent group-has-focus-visible:outline-navy"></div>
                                    </article>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        {{-- Fotoğraflarla MÜMDER: a bento collage of real event photographs. --}}
        @if (count($collage) > 0)
            <section data-section="photos" aria-labelledby="fotograflar-baslik" class="glow-ice bg-ice py-16 md:py-24">
                <div class="{{ $wrap }}">
                    <div class="{{ $sectionHead }}">
                        <h2 id="fotograflar-baslik" class="{{ $h2 }}">Fotoğraflarla MÜMDER</h2>
                        <a href="/medya/galeri" class="{{ $pillOutline }} self-start md:self-auto">
                            Galeriye git
                            <x-icon name="arrow-right" class="size-5" />
                        </a>
                    </div>

                    <ul class="grid rows-bento grid-flow-dense grid-cols-2 gap-3 md:grid-cols-4 md:gap-4">
                        @foreach ($collage as $photo)
                            <li class="{{ $bento[$loop->index] ?? '' }}">
                                <figure class="group size-full overflow-hidden rounded-card bg-ice-deep shadow-soft transition duration-300 hover:shadow-lift">
                                    <x-image :src="$photo['url']" :srcset="$photo['srcset']" :sizes="$loop->first ? '(min-width: 64rem) 50vw, 100vw' : '(min-width: 64rem) 25vw, 50vw'" :alt="$photo['alt']" class="size-full object-cover transition-transform duration-300 motion-safe:group-hover:scale-105" />
                                </figure>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        {{-- Neler Sunuyoruz: eight cards in stepped ice-blue tones; hover turns them navy. --}}
        @if ($on('services') && $services !== [])
            <section data-section="services" aria-labelledby="neler-sunuyoruz-baslik" class="bg-white py-16 md:py-24">
                <div class="{{ $wrap }}">
                    <div class="{{ $sectionHead }}">
                        <h2 id="neler-sunuyoruz-baslik" class="{{ $h2 }}">Neler Sunuyoruz</h2>
                    </div>

                    <ul class="grid gap-3 sm:grid-cols-2 md:gap-4 lg:grid-cols-4">
                        @foreach ($services as $service)
                            <li>
                                <article class="group relative flex h-full flex-col gap-3 rounded-card p-6 text-navy transition duration-300 hover:bg-navy hover:text-white hover:shadow-lift motion-safe:hover:-translate-y-1 md:p-7 {{ $tones[$loop->index % 8] }}">
                                    <h3 class="font-serif text-xl font-semibold break-words">
                                        @if (filled($service['link']))
                                            <a href="{{ $service['link'] }}" class="after:absolute after:inset-0 after:rounded-card">{{ $service['title'] }}</a>
                                        @else
                                            {{ $service['title'] }}
                                        @endif
                                    </h3>
                                    <p class="text-base text-ink transition-colors duration-300 group-hover:text-white">{{ $service['description'] }}</p>
                                </article>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        {{-- Değerli Mezunlarımız: six photograph cards. --}}
        @if (count($alumni) > 0)
            <section data-section="alumni" aria-labelledby="mezunlar-baslik" class="glow-white bg-ice-deep py-16 md:py-24">
                <div class="{{ $wrap }}">
                    <div class="{{ $sectionHead }}">
                        <h2 id="mezunlar-baslik" class="{{ $h2 }}">Değerli Mezunlarımız</h2>
                        <a href="/mezunlar/degerli-mezunlarimiz" class="{{ $pillOutline }} self-start md:self-auto">
                            Tüm mezunlar
                            <x-icon name="arrow-right" class="size-5" />
                        </a>
                    </div>

                    <ul class="grid grid-cols-2 gap-3 md:gap-6 lg:grid-cols-3">
                        @foreach ($alumni as $person)
                            <li>
                                <article class="group flex h-full flex-col overflow-hidden rounded-card bg-white shadow-soft transition duration-300 motion-safe:hover:-translate-y-1 hover:shadow-lift">
                                    <div class="aspect-4/5 overflow-hidden bg-ice sm:aspect-5/4">
                                        <x-image :src="$person['photoUrl']" :srcset="$person['photoSrcset']" sizes="(min-width: 64rem) 33vw, 50vw" :alt="$person['photoAlt']" :redundant-with="$person['name']" class="size-full object-cover object-top transition-transform duration-300 motion-safe:group-hover:scale-105" />
                                    </div>
                                    <div class="flex flex-1 flex-col gap-2 p-5 md:p-6">
                                        <h3 class="font-serif text-lg font-semibold break-words text-navy md:text-xl">{{ $person['name'] }}</h3>
                                        @if (filled($person['title']))
                                            <p class="line-clamp-4 text-base text-ink-muted">{{ $person['title'] }}</p>
                                        @endif
                                    </div>
                                </article>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        {{-- Başkan'dan Mesaj: one large ice-blue rounded card, a round photo and a big serif quotation. --}}
        @if ($on('president') && $president !== null)
            <section data-section="president" aria-labelledby="baskandan-mesaj-baslik" class="bg-white py-16 md:py-24">
                <div class="{{ $wrap }}">
                    <div class="{{ $sectionHead }}">
                        <h2 id="baskandan-mesaj-baslik" class="{{ $h2 }}">Başkan'dan Mesaj</h2>
                    </div>

                    <figure class="glow-white grid items-center gap-8 rounded-panel bg-ice-deep p-6 shadow-soft md:p-10 lg:grid-cols-3 lg:gap-12 lg:p-14">
                        <div class="flex justify-center">
                            @if (filled($president['photoUrl']))
                                <div class="size-56 overflow-hidden rounded-full border-8 border-white bg-white shadow-lift md:size-64">
                                    <x-image :src="$president['photoUrl']" sizes="16rem" :alt="$president['name']" :redundant-with="$president['name']" class="size-full object-cover object-top" />
                                </div>
                            @else
                                <div aria-hidden="true" class="flex size-56 items-center justify-center rounded-full border-8 border-white bg-white font-serif text-4xl font-semibold text-navy shadow-lift md:size-64"><x-initials :name="$president['name']" /></div>
                            @endif
                        </div>

                        <div class="min-w-0 lg:col-span-2">
                            <blockquote>
                                <p class="font-serif text-xl break-words text-navy xl:text-2xl">{{ $president['quote'] }}</p>
                            </blockquote>
                            <figcaption class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-3">
                                <div class="min-w-0">
                                    <p class="text-lg font-semibold break-words text-ink">{{ $president['name'] }}</p>
                                    <p class="text-base break-words text-ink-muted">{{ $president['title'] }}</p>
                                </div>
                                @if (filled($president['url']))
                                    <a href="{{ $president['url'] }}" class="{{ $pillSolid }}">
                                        Mesajın tamamı
                                        <x-icon name="arrow-right" class="size-5" />
                                    </a>
                                @endif
                            </figcaption>
                        </div>
                    </figure>
                </div>
            </section>
        @endif

        {{-- İş birliği kurumları: grey logos on white tiles. --}}
        @if (count($partners) > 0)
            <section data-section="partners" aria-labelledby="kurumlar-baslik" class="glow-ice bg-ice py-16 md:py-24">
                <div class="{{ $wrap }}">
                    <div class="{{ $sectionHead }}">
                        <h2 id="kurumlar-baslik" class="{{ $h2 }}">İş Birliği Kurumlarımız</h2>
                        <a href="/mezunlar/anlasmali-kurumlar" class="{{ $pillOutline }} self-start md:self-auto">
                            Anlaşmalı kurumlar
                            <x-icon name="arrow-right" class="size-5" />
                        </a>
                    </div>

                    <ul class="flex flex-wrap justify-center gap-3 md:gap-4">
                        @foreach ($partners as $partner)
                            @if (filled($partner['logoUrl']))
                                <li>
                                    @if (filled($partner['url']))
                                        <a href="{{ $partner['url'] }}" rel="noopener" class="group flex h-28 w-44 items-center justify-center rounded-tile bg-white p-4 shadow-soft transition duration-300 hover:shadow-lift motion-safe:hover:-translate-y-1 md:w-56">
                                            <img src="{{ $partner['logoUrl'] }}" alt="{{ $partner['logoAlt'] }}" loading="lazy" decoding="async" class="size-full object-contain opacity-70 grayscale transition duration-300 group-hover:opacity-100 group-hover:grayscale-0">
                                        </a>
                                    @else
                                        <div class="group flex h-28 w-44 items-center justify-center rounded-tile bg-white p-4 shadow-soft md:w-56">
                                            <img src="{{ $partner['logoUrl'] }}" alt="{{ $partner['logoAlt'] }}" loading="lazy" decoding="async" class="size-full object-contain opacity-70 grayscale">
                                        </div>
                                    @endif
                                </li>
                            @endif
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        {{-- Kamu yararı (a slim, soft information card) and the membership band. --}}
        @if (($on('public_benefit') && filled($publicBenefitText)) || $on('membership_band'))
            <div class="bg-white pt-16 pb-16 md:pt-24 md:pb-24">
                <div class="{{ $wrap }} space-y-8 md:space-y-12">
                    @if ($on('public_benefit') && filled($publicBenefitText))
                        <section data-section="public_benefit" aria-labelledby="kamu-yarari-baslik" class="flex flex-col gap-4 rounded-card border-2 border-ice-deep bg-ice-soft px-6 py-6 md:flex-row md:items-center md:gap-10 md:px-10">
                            <h2 id="kamu-yarari-baslik" class="shrink-0 font-serif text-xl font-semibold text-navy md:max-w-64">Kamu yararına çalışan dernek</h2>
                            <p class="min-w-0 flex-1 text-base text-ink">{{ $publicBenefitText }}</p>
                            <a href="/hakkimizda/kamu-yarari-statusu" class="inline-flex min-h-11 shrink-0 items-center gap-2 self-start rounded-full px-1 text-base font-semibold text-navy underline decoration-transparent decoration-2 underline-offset-4 transition-colors duration-200 hover:decoration-current md:self-auto">
                                Kamu yararı statüsü
                                <x-icon name="arrow-right" class="size-4" />
                            </a>
                        </section>
                    @endif

                    @if ($on('membership_band'))
                        <section data-section="membership_band" aria-labelledby="uyelik-baslik" data-surface="dark" class="glow-navy grid items-center gap-10 overflow-hidden rounded-panel bg-navy p-8 text-white shadow-lift md:p-14 lg:grid-cols-2">
                            <div class="min-w-0">
                                <h2 id="uyelik-baslik" class="font-serif text-3xl tracking-tight text-white">Aramıza katılın</h2>
                                <p class="mt-4 max-w-xl text-lg text-ice-deep">MÜMDER'e üye olun, mezunlar topluluğunun bir parçası olun.</p>
                                <div class="mt-8 flex flex-wrap gap-3">
                                    <a href="/uye-ol" class="{{ $pillLight }} min-h-14! px-8! text-lg!">Üye Ol</a>
                                    <a href="/destek-ol" class="{{ $pillOutlineLight }} min-h-14! px-8! text-lg!">Destek Ol</a>
                                </div>
                            </div>

                            @if (count($bandPhotos) > 0)
                                <ul class="rows-band grid grid-cols-2 gap-3 md:gap-4">
                                    @foreach ($bandPhotos as $photo)
                                        <li @class(['row-span-2' => $loop->first])>
                                            <div class="size-full overflow-hidden rounded-tile bg-navy-mid">
                                                <x-image :src="$photo['url']" :srcset="$photo['srcset']" sizes="(min-width: 64rem) 20vw, 40vw" :alt="$photo['alt']" class="size-full object-cover" />
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </section>
                    @endif
                </div>
            </div>
        @endif
    </main>

    {{-- Footer: navy-dark, big rounded top edge, columns, round social pills. --}}
    <footer data-surface="dark" class="glow-navy rounded-t-panel bg-navy-dark text-white">
        <div class="{{ $wrap }} py-14 md:py-20">
            <div @class(['grid gap-10 md:grid-cols-2', $footerGrid])>
                <div class="min-w-0">
                    <x-logo tone="light" size="lg" class="min-h-11" />
                    <p class="mt-5 text-lg font-semibold break-words text-white">{{ $footerOrg }}</p>
                    @if ($footerAddress)
                        <address class="mt-3 text-base break-words whitespace-pre-line text-ice-deep not-italic">{{ $footerAddress }}</address>
                    @endif
                </div>

                @foreach ($footerColumns as $index => $column)
                    <nav aria-labelledby="alt-bilgi-{{ $index }}" class="min-w-0">
                        <h2 id="alt-bilgi-{{ $index }}" class="font-serif text-xl font-semibold text-white">{{ $column->label }}</h2>
                        <ul class="mt-4">
                            @foreach ($column->children as $item)
                                <li>
                                    @if (filled($item->url))
                                        <a href="{{ $item->url }}" class="{{ $footerLink }}">{{ $item->label }}</a>
                                    @else
                                        <span class="inline-flex min-h-11 items-center text-ice-deep">{{ $item->label }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </nav>
                @endforeach

                @if ($phone || $email || $accounts->isNotEmpty())
                    <div class="min-w-0">
                        <h2 class="font-serif text-xl font-semibold text-white">İletişim</h2>
                        @if ($phone || $email)
                            <ul class="mt-4">
                                @if ($phone)
                                    <li><a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" class="{{ $footerLink }}">{{ $phone }}</a></li>
                                @endif
                                @if ($email)
                                    <li><a href="mailto:{{ $email }}" class="{{ $footerLink }}">{{ $email }}</a></li>
                                @endif
                            </ul>
                        @endif
                        @if ($accounts->isNotEmpty())
                            <ul class="mt-4 flex flex-wrap gap-2">
                                @foreach ($accounts as $account)
                                    <li>
                                        <a href="{{ $account['url'] }}" rel="noopener" aria-label="{{ $account['label'] }}" class="inline-flex size-12 items-center justify-center rounded-full bg-white/10 text-white transition duration-200 hover:bg-white hover:text-navy motion-safe:hover:-translate-y-0.5">
                                            <x-icon :name="$account['icon']" class="size-5" />
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endif
            </div>

            <div class="mt-12 flex flex-col gap-4 border-t border-navy-mid pt-6 text-sm md:flex-row md:items-center md:justify-between md:gap-8">
                <p class="text-ice-deep">© {{ now('Europe/Istanbul')->year }} {{ $footer->copyright_holder }}@if (filled($footer->footer_text)) · {{ $footer->footer_text }}@endif</p>

                @if ($footerFlat->isNotEmpty())
                    <nav aria-label="Yasal bağlantılar">
                        <ul class="flex flex-wrap gap-x-6">
                            @foreach ($footerFlat as $item)
                                <li>
                                    @if (filled($item->url))
                                        <a href="{{ $item->url }}" class="{{ $footerLink }}">{{ $item->label }}</a>
                                    @else
                                        <span class="inline-flex min-h-11 items-center text-ice-deep">{{ $item->label }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </nav>
                @endif
            </div>
        </div>
    </footer>
</body>
</html>
