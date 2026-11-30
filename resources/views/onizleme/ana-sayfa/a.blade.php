{{--
    Home page direction A, "Kurumsal Premium" (local preview, /_onizleme/ana-sayfa/a). A full HTML document with its own
    header and footer. Navy #003366 plus one bronze accent; layered shadows; 12 to 20 px corners.
    Behaviour reuses the existing Alpine components: slider (hero), disclosure (menus), mobileMenu (drawer).
    New and local to this direction: yonAHeader (scroll state of the header) and yonAHeroDots (dots with progress bars).
    Markup is written here instead of with <x-site-header> / <x-slider> etc.: those are styled for the white, flat theme
    and cannot sit transparent on a photograph.
--}}
@php
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Facades\Storage;

    $buttons = $headerMenu->filter(fn ($node) => $node->isButton)->values();
    $links = $headerMenu->reject(fn ($node) => $node->isButton)->values();

    $hasSlider = ($sections['slider'] ?? false) && $slides->isNotEmpty();
    $slideCount = $slides->count();

    // One look for every text link with an arrow, one for the section headings.
    $more = 'group/more inline-flex min-h-11 items-center gap-2 font-semibold text-navy transition-colors duration-200 hover:text-gold-deep';
    $h2 = 'mt-5 font-serif text-3xl text-navy md:text-4xl';
    $h2Dark = 'mt-5 font-serif text-3xl text-white md:text-4xl';
    $wrap = 'mx-auto w-full max-w-content px-6 lg:px-8';
    $cardLift = 'transition-[transform,box-shadow] duration-200 ease-out motion-safe:hover:-translate-y-1 hover:shadow-lift';

    $gold = 'inline-flex min-h-12 items-center justify-center gap-2 rounded-md bg-gold px-5 md:px-6 font-semibold text-navy-deep transition-colors duration-200 hover:bg-gold-light';
    $ghost = 'inline-flex min-h-12 items-center justify-center gap-2 rounded-md border border-white/70 px-5 md:px-6 font-semibold text-white transition-colors duration-200 hover:border-white hover:bg-white hover:text-navy';

    $logoImageDark = filled($general->logo_path) ? Storage::disk('public')->url($general->logo_path) : null;
    $logoImageLight = filled($general->logo_light_path) ? Storage::disk('public')->url($general->logo_light_path) : null;

    // storage/240 in the preview data is a truncated upload (the lower two thirds are flat grey): keep it out of the mosaic.
    $photos = collect($galleryPhotos)->reject(fn (array $photo): bool => str_contains($photo['url'], '/storage/240/'))->values();
    // One photograph per gallery title (neighbouring tiles must not repeat the same scene); the first seven are the mosaic, the next one is the membership band.
    $distinct = $photos->unique('galleryTitle')->values();
    $distinct = $distinct->count() >= 8 ? $distinct : $photos;
    $mosaic = $distinct->take(7)->values();
    $bandPhoto = $distinct->get(7) ?? $distinct->last();

    $quick = [
        ['Burs Başvurusu', 'İhtiyaç sahibi öğrencilerimize eğitim hayatlarında destek sağlıyoruz.', '/burs/burs-basvurusu'],
        ['Üye Ol', 'Mezunlar topluluğunun bir parçası olun, ağımızdan yararlanın.', '/uye-ol'],
        ['Etkinlikler', 'Geziler, buluşmalar ve seminerlerle bir araya geliyoruz.', '/faaliyetler/etkinlikler'],
        ['Destek Ol', 'Bağışınızla yeni burslara ve projelere ortak olun.', '/destek-ol'],
    ];

    $statItems = $stats !== []
        ? collect($stats)->map(fn (array $stat): array => ['label' => $stat['label'], 'value' => $stat['value'].($stat['suffix'] ?? '')])->all()
        : array_map(fn (): array => ['label' => 'Rakam girilecek', 'value' => '—'], range(1, 4));
    $statsPlaceholder = $stats === [];

    $featured = $latestPosts->first();
    $otherPosts = $latestPosts->slice(1, 4)->values();

    $names = ['instagram' => 'Instagram', 'facebook' => 'Facebook', 'linkedin' => 'LinkedIn', 'x' => 'X', 'youtube' => 'YouTube', 'nsosyal' => 'NSosyal'];
    $accounts = collect($names)
        ->map(fn ($name, $key) => ['icon' => $key, 'label' => 'MÜMDER '.$name, 'url' => trim((string) $social->{$key})])
        ->filter(fn ($account) => preg_match('/^https?:\/\/[^\s<>"]+$/i', $account['url']) === 1);
    // Settings that still hold a "{{PLACEHOLDER}}" are not printed as they are.
    $real = fn (?string $value): string => str_contains((string) $value, '{{') ? '' : trim((string) $value);
    $orgName = $real($general->org_full_name) ?: 'Marmara Üniversitesi Mezun ve Mensupları Derneği';
    $address = $real($general->address);
    $phone = $real($general->phone);
    $email = $real($general->email);
    $footerColumn = $footerMenu->first(fn ($node) => $node->children->isNotEmpty());
    $footerFlat = $footerMenu->filter(fn ($node) => $node->children->isEmpty())->values();
@endphp
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Yön A · Kurumsal Premium · Ana sayfa | MÜMDER</title>
    @vite(['resources/css/onizleme/ana-sayfa-a.css', 'resources/js/site.js'])
    {{-- Without scripts the header cannot turn solid on scroll: it stays white with dark text. --}}
    <noscript><style>.a-header{background:var(--color-white);box-shadow:var(--shadow-header);color:var(--color-ink)}.a-header [data-header-ink]{color:var(--color-ink)}</style></noscript>
</head>
<body class="min-h-dvh overflow-x-clip">
    <a href="#icerik" class="sr-only rounded-md bg-navy px-4 py-3 font-semibold text-white focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-50">İçeriğe atla</a>

    {{-- ============================== Header ============================== --}}
    <header x-data="yonAHeader" x-bind="root" data-scrolled="false" class="a-header group/header fixed inset-x-0 top-0 z-40 text-white data-[scrolled=true]:text-ink">
        <div class="{{ $wrap }}">
            <div class="relative flex h-(--header-h) items-center justify-between gap-4">
                {{-- Logo: the wordmark is large; the full name beside it appears when there is room. --}}
                <a href="/" aria-label="MÜMDER ana sayfa" class="group/logo inline-flex min-h-11 shrink-0 items-center gap-4 rounded-sm">
                    @if ($logoImageDark || $logoImageLight)
                        <img src="{{ $logoImageLight ?? $logoImageDark }}" alt="MÜMDER" height="56" class="h-10 w-auto group-data-[scrolled=true]/header:hidden lg:h-14">
                        <img src="{{ $logoImageDark ?? $logoImageLight }}" alt="MÜMDER" height="56" class="hidden h-10 w-auto group-data-[scrolled=true]/header:block lg:h-14">
                    @else
                        <span data-header-ink class="font-serif text-2xl font-semibold tracking-wide text-white transition-colors duration-200 group-data-[scrolled=true]/header:text-navy md:text-2xl xl:text-3xl">MÜMDER</span>
                    @endif
                    <span aria-hidden="true" class="hidden h-10 w-px bg-gold-light group-data-[scrolled=true]/header:bg-gold 3xl:block"></span>
                    <span data-header-ink class="hidden max-w-44 text-xs leading-snug font-medium text-white transition-colors duration-200 group-data-[scrolled=true]/header:text-ink-muted 3xl:block">Marmara Üniversitesi Mezun ve Mensupları Derneği</span>
                </a>

                {{-- Desktop menu --}}
                <nav aria-label="Ana menü" class="hidden h-full lg:block">
                    <ul class="flex h-full items-stretch">
                        @foreach ($links as $node)
                            @php
                                $panelId = 'ust-menu-panel-'.$loop->iteration;
                                $isMega = $node->children->contains(fn ($child) => $child->children->isNotEmpty());
                                $tag = $node->url ? 'a' : 'span';
                                $itemClass = 'inline-flex h-full items-center border-b-2 border-transparent px-2 text-menu font-semibold whitespace-nowrap transition-colors duration-200 hover:border-gold-light group-data-[scrolled=true]/header:hover:border-gold xl:px-3.5';
                            @endphp

                            @if ($node->children->isEmpty())
                                <li class="flex">
                                    <{{ $tag }} @if ($node->url) href="{{ $node->url }}" @endif data-header-ink class="{{ $itemClass }}">{{ $node->label }}</{{ $tag }}>
                                </li>
                            @else
                                @php
                                    $ownLink = filled($node->url) && ! $node->children->contains(fn ($child) => $child->url === $node->url);
                                @endphp
                                <li x-data="disclosure" x-bind="root" @class(['flex', 'relative' => ! $isMega])>
                                    <button type="button" x-ref="trigger" x-bind="trigger" aria-expanded="false" aria-controls="{{ $panelId }}" data-header-ink class="group {{ $itemClass }} gap-1">
                                        {{ $node->label }}
                                        <x-icon name="chevron-down" class="hidden size-4 transition-transform duration-200 group-aria-expanded:rotate-180 xl:block" />
                                    </button>

                                    @if ($isMega)
                                        {{-- Mega menu: a rounded, shadowed panel under the row. The padding on top keeps the pointer inside the entry while it moves down. --}}
                                        <div id="{{ $panelId }}" x-bind="panel" x-cloak class="absolute inset-x-0 top-full z-50 flex justify-center pt-2">
                                            <div class="flex w-full max-w-5xl overflow-hidden rounded-xl border border-line bg-white text-ink shadow-panel">
                                                <div class="min-w-0 flex-1 columns-3 gap-x-8 p-8">
                                                    @foreach ($node->children as $child)
                                                        <div class="mb-6 break-inside-avoid">
                                                            <p class="font-serif text-lg font-semibold text-navy">
                                                                @if ($child->url)
                                                                    <a href="{{ $child->url }}" class="flex min-h-11 items-center underline decoration-gold decoration-2 underline-offset-8 transition-colors duration-200 hover:text-gold-deep">{{ $child->label }}</a>
                                                                @else
                                                                    <span class="flex min-h-11 items-center">{{ $child->label }}</span>
                                                                @endif
                                                            </p>
                                                            @if ($child->children->isNotEmpty())
                                                                <ul>
                                                                    @foreach ($child->children as $grand)
                                                                        <li>
                                                                            @if ($grand->url)
                                                                                <a href="{{ $grand->url }}" class="flex min-h-11 items-center text-base text-ink transition-colors duration-200 hover:text-navy hover:underline hover:decoration-gold hover:decoration-2 hover:underline-offset-4">{{ $grand->label }}</a>
                                                                            @else
                                                                                <span class="flex min-h-11 items-center text-base">{{ $grand->label }}</span>
                                                                            @endif
                                                                        </li>
                                                                    @endforeach
                                                                </ul>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                </div>

                                                @if (filled($node->description))
                                                    <div data-surface="dark" class="a-dark-ground flex w-72 shrink-0 flex-col justify-center p-8 text-white">
                                                        <span aria-hidden="true" class="a-rule"></span>
                                                        <p class="mt-5 font-serif text-xl font-semibold">{{ $node->label }}</p>
                                                        <p class="mt-3 text-base text-navy-line">{{ $node->description }}</p>
                                                        @if ($node->url)
                                                            <a href="{{ $node->url }}" class="mt-5 inline-flex min-h-11 items-center gap-2 font-semibold text-gold-light transition-colors duration-200 hover:text-white">
                                                                {{ $node->label }} sayfası
                                                                <x-icon name="arrow-right" class="size-4" />
                                                            </a>
                                                        @endif
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    @else
                                        <div id="{{ $panelId }}" x-bind="panel" x-cloak class="absolute top-full left-0 z-50 pt-2">
                                            <ul class="min-w-64 rounded-xl border border-line bg-white py-2 text-ink shadow-panel">
                                                @if ($ownLink)
                                                    <li class="mb-1 border-b border-line pb-1">
                                                        <a href="{{ $node->url }}" class="flex min-h-11 items-center gap-2 px-5 text-base font-semibold text-navy transition-colors duration-200 hover:bg-navy-wash hover:text-gold-deep">
                                                            {{ $node->label }} sayfası
                                                            <x-icon name="arrow-right" class="size-4" />
                                                        </a>
                                                    </li>
                                                @endif
                                                @foreach ($node->children as $child)
                                                    <li>
                                                        @if ($child->url)
                                                            <a href="{{ $child->url }}" class="flex min-h-11 items-center px-5 text-base transition-colors duration-200 hover:bg-navy-wash hover:text-navy">{{ $child->label }}</a>
                                                        @else
                                                            <span class="flex min-h-11 items-center px-5 text-base">{{ $child->label }}</span>
                                                        @endif
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif
                                </li>
                            @endif
                        @endforeach
                    </ul>
                </nav>

                {{-- Desktop buttons: Üye Ol outlined, Destek Ol in bronze --}}
                <div class="hidden shrink-0 items-center gap-2 lg:flex xl:gap-3">
                    @foreach ($buttons as $node)
                        @php $solid = $node->buttonStyle === \App\Enums\ButtonStyle::Solid; @endphp
                        <a
                            @if ($node->url) href="{{ $node->url }}" @endif
                            @class([
                                'inline-flex min-h-12 items-center justify-center rounded-md px-3 text-menu font-semibold whitespace-nowrap transition-colors duration-200 xl:px-6',
                                'bg-gold text-navy-deep hover:bg-gold-light' => $solid,
                                'border border-white/70 text-white hover:border-white hover:bg-white hover:text-navy group-data-[scrolled=true]/header:border-navy group-data-[scrolled=true]/header:text-navy group-data-[scrolled=true]/header:hover:bg-navy group-data-[scrolled=true]/header:hover:text-white' => ! $solid,
                            ])
                        >{{ $node->label }}</a>
                    @endforeach
                </div>

                {{-- Below 1024 px: Destek Ol and the drawer --}}
                <div x-data="mobileMenu" class="flex shrink-0 items-center gap-2 lg:hidden">
                    @php $primary = $buttons->first(fn ($node) => $node->buttonStyle === \App\Enums\ButtonStyle::Solid); @endphp
                    @if ($primary)
                        <a href="{{ $primary->url }}" class="inline-flex min-h-11 items-center justify-center rounded-md bg-gold px-4 text-sm font-semibold whitespace-nowrap text-navy-deep transition-colors duration-200 hover:bg-gold-light">{{ $primary->label }}</a>
                    @endif

                    <button type="button" x-ref="opener" x-bind="opener" aria-expanded="false" aria-controls="mobil-menu" data-header-ink class="inline-flex min-h-11 items-center gap-2 rounded-md border border-white/70 px-3 text-sm font-semibold text-white transition-colors duration-200 group-data-[scrolled=true]/header:border-navy group-data-[scrolled=true]/header:text-navy sm:px-4">
                        <x-icon name="menu" />
                        <span class="max-xs:sr-only">Menü</span>
                    </button>

                    <div id="mobil-menu" x-ref="drawer" x-bind="drawer" x-cloak role="dialog" aria-modal="true" aria-label="Menü" class="fixed inset-0 z-50 overflow-y-auto overscroll-contain bg-cream text-ink">
                        <div class="{{ $wrap }} flex min-h-full flex-col">
                            <div class="flex h-(--header-h) shrink-0 items-center justify-between gap-4">
                                <a href="/" aria-label="MÜMDER ana sayfa" class="inline-flex min-h-11 items-center font-serif text-2xl font-semibold tracking-wide text-navy md:text-3xl">MÜMDER</a>
                                <button type="button" x-ref="close" x-bind="closer" data-drawer-close class="inline-flex min-h-11 items-center gap-2 rounded-md border border-navy px-4 font-semibold text-navy transition-colors duration-200 hover:bg-navy hover:text-white">
                                    <x-icon name="close" />
                                    Kapat
                                </button>
                            </div>

                            <nav aria-label="Mobil menü" class="border-t border-gold">
                                <ul class="divide-y divide-line">
                                    @foreach ($links as $node)
                                        @php $ownLink = filled($node->url) && ! $node->children->contains(fn ($child) => $child->url === $node->url); @endphp
                                        <li>
                                            @if ($node->children->isEmpty())
                                                <a href="{{ $node->url }}" class="flex min-h-14 items-center font-serif text-xl font-semibold text-navy">{{ $node->label }}</a>
                                            @else
                                                <details class="group">
                                                    <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 font-serif text-xl font-semibold text-navy [&::-webkit-details-marker]:hidden">
                                                        {{ $node->label }}
                                                        <x-icon name="chevron-down" class="size-5 shrink-0 transition-transform duration-200 group-open:rotate-180" />
                                                    </summary>
                                                    <ul class="pb-4">
                                                        @if ($ownLink)
                                                            <li><a href="{{ $node->url }}" class="flex min-h-11 items-center gap-2 font-semibold text-navy">{{ $node->label }} sayfası <x-icon name="arrow-right" class="size-4" /></a></li>
                                                        @endif
                                                        @foreach ($node->children as $child)
                                                            <li>
                                                                <a href="{{ $child->url }}" class="flex min-h-11 items-center font-semibold text-ink">{{ $child->label }}</a>
                                                                @if ($child->children->isNotEmpty())
                                                                    <ul class="ml-1 border-l border-gold pl-4">
                                                                        @foreach ($child->children as $grand)
                                                                            <li><a href="{{ $grand->url }}" class="flex min-h-11 items-center text-ink-muted">{{ $grand->label }}</a></li>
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
                                    @php $solid = $node->buttonStyle === \App\Enums\ButtonStyle::Solid; @endphp
                                    <a href="{{ $node->url }}" @class([
                                        'inline-flex min-h-12 w-full items-center justify-center rounded-md px-6 font-semibold transition-colors duration-200 sm:flex-1',
                                        'bg-gold text-navy-deep hover:bg-gold-light' => $solid,
                                        'border border-navy text-navy hover:bg-navy hover:text-white' => ! $solid,
                                    ])>{{ $node->label }}</a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main id="icerik" tabindex="-1" class="focus:outline-none">
        <h1 class="sr-only">Marmara Üniversitesi Mezun ve Mensupları Derneği</h1>

        {{-- ============================== Hero: the sliding news ============================== --}}
        @if ($hasSlider)
            <section data-hero-slider data-surface="dark" x-data="slider" x-bind="region" aria-roledescription="carousel" aria-label="Öne çıkan haberler" class="a-hero a-hero-ground relative isolate overflow-hidden text-white">
                <div :aria-live="live" aria-live="off" class="absolute inset-0">
                    @foreach ($slides as $post)
                        @php $day = $post->published_at?->timezone('Europe/Istanbul'); @endphp
                        <div data-slide role="group" aria-roledescription="slide" aria-label="{{ $loop->iteration }} / {{ $slideCount }}" @if (! $loop->first) hidden @endif class="absolute inset-0 flex">
                            @if ($post->coverUrl('1440'))
                                <x-image
                                    :src="$post->coverUrl('1440')"
                                    :srcset="$post->coverSrcset()"
                                    sizes="100vw"
                                    :alt="(string) $post->cover_alt"
                                    :redundant-with="$post->title"
                                    :eager="$loop->first"
                                    class="absolute inset-0 size-full object-cover object-center"
                                />
                            @endif
                            <div aria-hidden="true" class="a-hero-shade absolute inset-0"></div>

                            <div class="{{ $wrap }} a-hero-pad relative z-10 flex flex-col justify-end pb-48 md:pb-52 lg:pb-44">
                                <div class="max-w-4xl min-w-0">
                                    @if ($day)
                                        <p class="flex items-center gap-4 text-sm font-semibold tracking-wide text-gold-light uppercase">
                                            <span aria-hidden="true" class="a-rule"></span>
                                            <time datetime="{{ $day->toDateString() }}">{{ $day->translatedFormat('j F Y') }}</time>
                                        </p>
                                    @endif

                                    <h2 class="mt-5 line-clamp-4 font-serif text-display md:line-clamp-3 font-semibold break-words text-white">{{ $post->title }}</h2>

                                    @if (filled($post->excerptText()))
                                        <p class="mt-5 hidden max-w-2xl line-clamp-2 text-lg text-white md:block">{{ $post->excerptText() }}</p>
                                    @endif

                                    <div class="mt-8 flex flex-wrap gap-3">
                                        <a href="{{ $post->url() }}" class="{{ $gold }}">
                                            Haberi oku<span class="sr-only">: {{ $post->title }}</span>
                                            <x-icon name="arrow-right" class="size-5" />
                                        </a>
                                        <a href="/medya/haberler" class="{{ $ghost }}">Tüm haberler</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($slideCount > 1)
                    {{-- Controls: pause, then the dots with their progress bars. Hidden until scripts run: without them nothing moves. --}}
                    <div x-cloak data-slider-controls class="pointer-events-none absolute inset-x-0 bottom-32 z-20 lg:bottom-36">
                        <div class="{{ $wrap }}">
                            <div class="flex justify-end"><div class="pointer-events-auto inline-flex items-center gap-1">
                                <button type="button" x-show="canAutoplay" :aria-label="toggleLabel" aria-label="Durdur" @click="toggle" class="inline-flex size-11 shrink-0 items-center justify-center rounded-full border border-white/70 bg-navy-deep/60 text-white transition-colors duration-200 hover:border-white hover:bg-white hover:text-navy">
                                    <span x-show="playing"><x-icon name="pause" class="size-4" /></span>
                                    <span x-show="stopped" x-cloak><x-icon name="play" class="size-4" /></span>
                                </button>

                                <div x-data="yonAHeroDots" data-running="false" class="a-dots flex items-center" role="group" aria-label="Haber seçimi">
                                    @foreach ($slides as $post)
                                        <button type="button" data-dot data-index="{{ $loop->index }}" @click="go" aria-current="{{ $loop->first ? 'true' : 'false' }}" aria-label="{{ $loop->iteration }}. haber: {{ $post->title }}" class="a-dot flex h-11 w-11 items-center transition-[width] duration-200 aria-[current=true]:w-16 md:aria-[current=true]:w-20">
                                            <span class="relative block h-1 w-full overflow-hidden rounded-full bg-white/40">
                                                <span class="a-dot-fill absolute inset-0 bg-gold-light"></span>
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            </div></div>
                        </div>
                    </div>
                @endif
            </section>
        @else
            <div class="a-hero a-hero-ground" aria-hidden="true"></div>
        @endif

        {{-- ============================== Hızlı erişim: four cards over the hero edge ============================== --}}
        <section aria-labelledby="hizli-erisim" class="relative z-20 -mt-24 pb-20 md:-mt-28 md:pb-24 lg:-mt-32">
            <div class="{{ $wrap }}">
                <h2 id="hizli-erisim" class="sr-only">Hızlı erişim</h2>
                <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4 xl:gap-6">
                    @foreach ($quick as [$title, $text, $href])
                        <li class="flex">
                            <a href="{{ $href }}" class="group relative flex w-full flex-col overflow-hidden rounded-xl bg-white p-7 shadow-card {{ $cardLift }} after:absolute after:inset-x-0 after:bottom-0 after:h-1 after:origin-left after:scale-x-0 after:bg-gold after:transition-transform after:duration-200 hover:after:scale-x-100 focus-visible:after:scale-x-100">
                                <span class="flex items-start justify-between gap-4">
                                    <span class="font-serif text-xl font-semibold text-navy">{{ $title }}</span>
                                    <span aria-hidden="true" class="flex size-10 shrink-0 items-center justify-center rounded-full bg-navy-wash text-navy transition-colors duration-200 group-hover:bg-navy group-hover:text-white">
                                        <x-icon name="arrow-right" class="size-5" />
                                    </span>
                                </span>
                                <span class="mt-3 text-base text-ink-muted">{{ $text }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        {{-- ============================== Sayılarla MÜMDER ============================== --}}
        <section aria-labelledby="sayilarla" data-surface="dark" class="a-dark-ground py-20 text-white md:py-28">
            <div class="{{ $wrap }}">
                <div>
                    <span aria-hidden="true" class="a-rule block"></span>
                    <div class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2">
                        <h2 id="sayilarla" class="font-serif text-3xl text-white md:text-4xl">Sayılarla MÜMDER</h2>
                        @if ($statsPlaceholder)
                            <p class="rounded-full border border-gold-light px-3 py-1 text-xs font-semibold tracking-wider text-gold-light uppercase">Örnek</p>
                        @endif
                    </div>
                </div>

                <dl class="mt-12 grid grid-cols-2 gap-y-12 lg:mt-16 lg:grid-cols-4 lg:gap-y-0">
                    @foreach ($statItems as $stat)
                        <div @class([
                            'flex min-w-0 flex-col-reverse justify-end gap-3 border-l border-gold px-6 lg:px-8',
                            'max-lg:odd:border-l-0 max-lg:odd:pl-0' => true,
                            'lg:first:border-l-0 lg:first:pl-0' => true,
                        ])>
                            <dt class="text-base text-navy-line">{{ $stat['label'] }}</dt>
                            <dd class="font-serif text-figure font-semibold break-words text-gold-light">{{ $stat['value'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </section>

        {{-- ============================== Son Haberler ============================== --}}
        @if (($sections['latest_news'] ?? false) && $featured)
            @php
                $featuredDay = $featured->published_at?->timezone('Europe/Istanbul');
            @endphp
            <section aria-labelledby="son-haberler" class="py-20 md:py-28">
                <div class="{{ $wrap }}">
                    <div class="mb-10 flex flex-col gap-4 md:mb-14 md:flex-row md:items-end md:justify-between">
                        <div>
                            <span aria-hidden="true" class="a-rule block"></span>
                            <h2 id="son-haberler" class="{{ $h2 }}">Son Haberler</h2>
                        </div>
                        <a href="/medya/haberler" class="{{ $more }}">
                            Tüm haberler
                            <x-icon name="arrow-right" class="size-5 transition-transform duration-200 motion-safe:group-hover/more:translate-x-1" />
                        </a>
                    </div>

                    <div class="grid gap-6 lg:grid-cols-12 lg:gap-8">
                        {{-- Featured: a large card, the picture on top --}}
                        <article class="group relative flex flex-col overflow-hidden rounded-xl bg-white shadow-card {{ $cardLift }} lg:col-span-7">
                            <div class="relative aspect-video flex-1 overflow-hidden bg-navy-dark lg:aspect-auto lg:min-h-80">
                                @if ($featured->coverUrl())
                                    <x-image :src="$featured->coverUrl()" :srcset="$featured->coverSrcset()" sizes="(min-width: 64rem) 46rem, 100vw" :alt="(string) $featured->cover_alt" :redundant-with="$featured->title" class="size-full object-cover object-center transition-transform duration-200 ease-out motion-safe:group-hover:scale-103" />
                                @else
                                    <div aria-hidden="true" class="a-hero-ground size-full"></div>
                                @endif
                                @if ($featuredDay)
                                    <time datetime="{{ $featuredDay->toDateString() }}" class="absolute top-5 left-5 flex flex-col items-center rounded-md bg-white px-4 py-2 text-center shadow-card">
                                        <span class="font-serif text-2xl font-semibold leading-none text-navy">{{ $featuredDay->format('j') }}</span>
                                        <span class="mt-1 text-xs font-semibold tracking-wider text-gold-deep uppercase">{{ $featuredDay->translatedFormat('M Y') }}</span>
                                    </time>
                                @endif
                            </div>
                            <div class="flex flex-col p-7 md:p-9">
                                <h3 class="font-serif text-2xl text-navy md:text-3xl">
                                    <a href="{{ $featured->url() }}" class="line-clamp-3 after:absolute after:inset-0 focus-visible:outline-offset-4">{{ $featured->title }}</a>
                                </h3>
                                @if (filled($featured->excerptText()))
                                    <p class="mt-4 line-clamp-3 text-base text-ink-muted">{{ $featured->excerptText() }}</p>
                                @endif
                                <span aria-hidden="true" class="mt-6 inline-flex items-center gap-2 font-semibold text-navy group-hover:text-gold-deep">
                                    Haberi oku
                                    <x-icon name="arrow-right" class="size-5 transition-transform duration-200 motion-safe:group-hover:translate-x-1" />
                                </span>
                            </div>
                        </article>

                        {{-- The next four: compact cards, a thumbnail beside the text --}}
                        <ul class="grid content-start gap-4 lg:col-span-5 lg:gap-5">
                            @foreach ($otherPosts as $post)
                                @php $day = $post->published_at?->timezone('Europe/Istanbul'); @endphp
                                <li>
                                    <article class="group relative flex gap-4 rounded-xl bg-white p-3 shadow-card {{ $cardLift }} sm:gap-5">
                                        <div class="relative size-24 shrink-0 overflow-hidden rounded-lg bg-navy-dark sm:size-32">
                                            @if ($post->coverUrl())
                                                <x-image :src="$post->coverUrl()" :srcset="$post->coverSrcset()" sizes="8rem" :alt="(string) $post->cover_alt" :redundant-with="$post->title" class="size-full object-cover object-center" />
                                            @else
                                                <div aria-hidden="true" class="a-hero-ground size-full"></div>
                                            @endif
                                        </div>
                                        <div class="flex min-w-0 flex-1 flex-col justify-center py-1 pr-2">
                                            @if ($day)
                                                <p><time datetime="{{ $day->toDateString() }}" class="inline-block rounded-full bg-gold-tint px-3 py-0.5 text-xs font-semibold tracking-wide text-gold-deep uppercase">{{ $day->translatedFormat('j M Y') }}</time></p>
                                            @endif
                                            <h3 class="mt-2 font-serif text-lg font-semibold text-navy">
                                                <a href="{{ $post->url() }}" class="after:absolute after:inset-0 focus-visible:outline-offset-4">{{ $post->title }}</a>
                                            </h3>
                                        </div>
                                    </article>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </section>
        @endif

        {{-- ============================== Neler Sunuyoruz ============================== --}}
        @if ($services !== [])
            <section aria-labelledby="neler-sunuyoruz" class="bg-sand py-20 md:py-28">
                <div class="{{ $wrap }}">
                    <div class="mb-10 max-w-prose md:mb-14">
                        <span aria-hidden="true" class="a-rule block"></span>
                        <h2 id="neler-sunuyoruz" class="{{ $h2 }}">Neler Sunuyoruz</h2>
                    </div>

                    <ol class="grid gap-5 lg:grid-cols-2 lg:gap-6">
                        @foreach ($services as $service)
                            <li class="flex">
                                <div class="group relative flex w-full flex-col gap-4 rounded-xl bg-white p-7 shadow-card {{ $cardLift }} md:flex-row md:gap-8 md:p-9">
                                    <span aria-hidden="true" class="shrink-0 font-serif text-numeral font-normal text-gold md:w-24">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                    <div class="min-w-0 flex-1 border-t border-line pt-4 md:border-t-0 md:border-l md:pt-0 md:pl-8">
                                        <h3 class="font-serif text-xl font-semibold text-navy">
                                            @if (filled($service['link']))
                                                <a href="{{ $service['link'] }}" class="after:absolute after:inset-0 hover:text-gold-deep">{{ $service['title'] }}</a>
                                            @else
                                                {{ $service['title'] }}
                                            @endif
                                        </h3>
                                        <p class="mt-3 text-base text-ink-muted">{{ $service['description'] }}</p>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </section>
        @endif

        {{-- ============================== Fotoğraflarla MÜMDER: bento mosaic ============================== --}}
        @if ($mosaic->count() >= 5)
            @php
                // Tile shapes in a 2-column grid on a phone and a 4-column grid from 768 px.
                $shapes = [
                    'col-span-2 row-span-2',
                    '',
                    '',
                    'col-span-2',
                    '',
                    'md:col-span-2',
                    'max-md:col-span-2',
                ];
            @endphp
            <section aria-labelledby="galeri" data-surface="dark" class="bg-navy-deep py-20 text-white md:py-28">
                <div class="{{ $wrap }}">
                    <div class="mb-10 flex flex-col gap-4 md:mb-14 md:flex-row md:items-end md:justify-between">
                        <div>
                            <span aria-hidden="true" class="a-rule block"></span>
                            <h2 id="galeri" class="{{ $h2Dark }}">Fotoğraflarla MÜMDER</h2>
                        </div>
                        <a href="/medya/galeri" class="group/more inline-flex min-h-11 items-center gap-2 font-semibold text-gold-light transition-colors duration-200 hover:text-white">
                            Tüm galeri
                            <x-icon name="arrow-right" class="size-5 transition-transform duration-200 motion-safe:group-hover/more:translate-x-1" />
                        </a>
                    </div>

                    <ul class="a-bento grid grid-cols-2 gap-3 md:grid-cols-4 md:gap-4">
                        @foreach ($mosaic as $photo)
                            <li class="{{ $shapes[$loop->index] ?? '' }} group relative min-h-0 overflow-hidden rounded-xl bg-navy-dark shadow-card">
                                <x-image
                                    :src="$photo['url']"
                                    :srcset="$photo['srcset']"
                                    :sizes="$loop->first ? '(min-width: 48rem) 38rem, 100vw' : '(min-width: 48rem) 19rem, 50vw'"
                                    :alt="$photo['alt']"
                                    :redundant-with="$photo['galleryTitle']"
                                    class="size-full object-cover object-center transition-transform duration-200 ease-out motion-safe:group-hover:scale-105"
                                />
                                <div class="a-caption-shade absolute inset-x-0 bottom-0 px-4 pt-10 pb-3"><p class="line-clamp-2 text-xs font-semibold text-white md:text-sm">{{ $photo['galleryTitle'] }}</p></div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        {{-- ============================== Başkan'dan Mesaj ============================== --}}
        @if ($president)
            <section aria-labelledby="baskandan-mesaj" class="bg-navy-wash py-20 md:py-28">
                <div class="{{ $wrap }}">
                    <div class="grid items-center gap-14 lg:grid-cols-12 lg:gap-20">
                        {{-- A photograph card with a navy block pushed out behind it --}}
                        <div class="relative mx-auto w-full max-w-sm pr-4 pb-4 lg:col-span-5 lg:max-w-none lg:pr-6 lg:pb-6">
                            <div aria-hidden="true" class="absolute top-6 right-0 bottom-0 left-6 rounded-xl bg-navy lg:top-8 lg:left-8"></div>
                            <div class="relative aspect-4/5 overflow-hidden rounded-xl bg-navy-dark shadow-lift">
                                @if (filled($president['photoUrl']))
                                    <x-image :src="$president['photoUrl']" sizes="(min-width: 64rem) 30rem, 24rem" :alt="$president['name'].', '.$president['title']" class="a-portrait-zoom size-full object-cover" />
                                @else
                                    <div aria-hidden="true" class="a-hero-ground flex size-full items-center justify-center font-serif text-numeral font-normal text-gold-light"><x-initials :name="$president['name']" /></div>
                                @endif
                            </div>
                        </div>

                        <figure class="lg:col-span-7">
                            <span aria-hidden="true" class="a-rule block"></span>
                            <h2 id="baskandan-mesaj" class="{{ $h2 }}">Başkan'dan Mesaj</h2>
                            <blockquote class="mt-8">
                                <span aria-hidden="true" class="block h-14 font-serif text-numeral leading-none text-gold">“</span>
                                <p class="font-serif text-xl text-navy md:text-2xl">{{ $president['quote'] }}</p>
                            </blockquote>
                            <figcaption class="mt-10 border-t border-gold pt-6">
                                <p class="text-lg font-semibold text-ink">{{ $president['name'] }}</p>
                                <p class="text-base text-ink-muted">{{ $president['title'] }}</p>
                                @if (filled($president['url']))
                                    <a href="{{ $president['url'] }}" class="{{ $more }} mt-3">
                                        Mesajın tamamı
                                        <x-icon name="arrow-right" class="size-5 transition-transform duration-200 motion-safe:group-hover/more:translate-x-1" />
                                    </a>
                                @endif
                            </figcaption>
                        </figure>
                    </div>
                </div>
            </section>
        @endif

        {{-- ============================== Değerli Mezunlarımız ============================== --}}
        @if (count($alumni) > 0)
            <section aria-labelledby="mezunlar" class="py-20 md:py-28">
                <div class="{{ $wrap }}">
                    <div class="mb-10 flex flex-col gap-4 md:mb-14 md:flex-row md:items-end md:justify-between">
                        <div>
                            <span aria-hidden="true" class="a-rule block"></span>
                            <h2 id="mezunlar" class="{{ $h2 }}">Değerli Mezunlarımız</h2>
                        </div>
                        <a href="/mezunlar/degerli-mezunlarimiz" class="{{ $more }}">
                            Tüm mezunlarımız
                            <x-icon name="arrow-right" class="size-5 transition-transform duration-200 motion-safe:group-hover/more:translate-x-1" />
                        </a>
                    </div>

                    <ul class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-6 lg:gap-5">
                        @foreach ($alumni as $person)
                            <li class="flex">
                                <article class="group flex w-full flex-col overflow-hidden rounded-xl bg-white shadow-card {{ $cardLift }}">
                                    <div class="aspect-4/5 overflow-hidden bg-navy-dark">
                                        <x-image :src="$person['photoUrl']" :srcset="$person['photoSrcset']" sizes="(min-width: 64rem) 12rem, (min-width: 48rem) 24rem, 50vw" :alt="$person['photoAlt']" :redundant-with="$person['name']" class="size-full object-cover object-top transition-transform duration-200 ease-out motion-safe:group-hover:scale-105" />
                                    </div>
                                    <div class="flex flex-1 flex-col border-t-2 border-gold p-4">
                                        <h3 class="font-serif text-lg font-semibold text-navy">{{ $person['name'] }}</h3>
                                        @if (filled($person['title']))
                                            <p class="mt-1 text-sm text-ink-muted">{{ $person['title'] }}</p>
                                        @endif
                                    </div>
                                </article>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        {{-- ============================== Kamu yararı şeridi ============================== --}}
        @if (filled($publicBenefitText))
            <section aria-labelledby="kamu-yarari" class="bg-cream pb-20 md:pb-28">
                <div class="{{ $wrap }}">
                    <div class="a-rule-hair"></div>
                    <div class="mx-auto max-w-3xl py-12 text-center md:py-16">
                        <h2 id="kamu-yarari" class="font-sans text-sm font-semibold tracking-widest text-gold-deep uppercase">Kamu yararına çalışan dernek</h2>
                        <p class="mt-5 font-serif text-xl text-navy md:text-2xl">{{ $publicBenefitText }}</p>
                    </div>
                    <div class="a-rule-hair"></div>
                </div>
            </section>
        @endif

        {{-- ============================== Üyelik bandı ============================== --}}
        <section aria-labelledby="uyelik" data-surface="dark" class="relative isolate overflow-hidden bg-navy-deep py-24 text-white md:py-32">
            @if ($bandPhoto)
                <x-image :src="$bandPhoto['url']" :srcset="$bandPhoto['srcset']" sizes="100vw" alt="" class="absolute inset-0 -z-20 size-full object-cover object-center" />
            @endif
            <div aria-hidden="true" class="a-band-shade absolute inset-0 -z-10"></div>

            <div class="{{ $wrap }}">
                <div class="max-w-3xl">
                    <span aria-hidden="true" class="a-rule block"></span>
                    <h2 id="uyelik" class="mt-5 font-serif text-4xl text-white">Aramıza katılın</h2>
                    <p class="mt-5 max-w-xl text-lg text-white">MÜMDER'e üye olun, mezunlar topluluğunun bir parçası olun.</p>
                    <div class="mt-9 flex flex-wrap gap-3">
                        <a href="/uye-ol" class="{{ $gold }}">
                            Üye Ol
                            <x-icon name="arrow-right" class="size-5" />
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    {{-- ============================== Footer ============================== --}}
    <footer data-surface="dark" class="border-t border-gold bg-navy-deep text-white">
        <div class="{{ $wrap }} py-16 md:py-20">
            <div class="grid gap-12 md:grid-cols-2 lg:grid-cols-4 lg:gap-10">
                <div class="min-w-0">
                    @if ($logoImageLight ?? $logoImageDark)
                        <a href="/" aria-label="MÜMDER ana sayfa" class="inline-flex"><img src="{{ $logoImageLight ?? $logoImageDark }}" alt="MÜMDER" height="56" class="h-14 w-auto"></a>
                    @else
                        <a href="/" aria-label="MÜMDER ana sayfa" class="inline-flex min-h-11 items-center font-serif text-3xl font-semibold tracking-wide text-white">MÜMDER</a>
                    @endif
                    <p class="mt-5 text-base font-semibold text-white">{{ $orgName }}</p>
                    @if ($address !== '')
                        <address class="mt-3 text-base whitespace-pre-line text-navy-line not-italic">{{ $address }}</address>
                    @endif
                </div>

                @if ($footerColumn)
                    <nav aria-labelledby="footer-kurumsal" class="min-w-0">
                        <h2 id="footer-kurumsal" class="font-serif text-lg font-semibold text-white">{{ $footerColumn->label }}</h2>
                        <span aria-hidden="true" class="a-rule mt-3 block"></span>
                        <ul class="mt-4">
                            @foreach ($footerColumn->children as $item)
                                <li><a href="{{ $item->url }}" class="inline-flex min-h-11 min-w-11 items-center text-base text-navy-line transition-colors duration-200 hover:text-white hover:underline hover:decoration-gold hover:decoration-2 hover:underline-offset-4">{{ $item->label }}</a></li>
                            @endforeach
                        </ul>
                    </nav>
                @endif

                <nav aria-labelledby="footer-hizli" class="min-w-0">
                    <h2 id="footer-hizli" class="font-serif text-lg font-semibold text-white">Hızlı bağlantılar</h2>
                    <span aria-hidden="true" class="a-rule mt-3 block"></span>
                    <ul class="mt-4">
                        @foreach ($links->filter(fn ($node) => filled($node->url) && $node->label !== 'Hakkımızda') as $item)
                            <li><a href="{{ $item->url }}" class="inline-flex min-h-11 min-w-11 items-center text-base text-navy-line transition-colors duration-200 hover:text-white hover:underline hover:decoration-gold hover:decoration-2 hover:underline-offset-4">{{ $item->label }}</a></li>
                        @endforeach
                    </ul>
                </nav>

                <div class="min-w-0">
                    <h2 class="font-serif text-lg font-semibold text-white">İletişim</h2>
                    <span aria-hidden="true" class="a-rule mt-3 block"></span>
                    <ul class="mt-4">
                        @if ($phone !== '')
                            <li><a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" class="inline-flex min-h-11 items-center text-base text-navy-line transition-colors duration-200 hover:text-white">{{ $phone }}</a></li>
                        @endif
                        @if ($email !== '')
                            <li><a href="mailto:{{ $email }}" class="inline-flex min-h-11 items-center text-base break-all text-navy-line transition-colors duration-200 hover:text-white">{{ $email }}</a></li>
                        @endif
                    </ul>

                    @if ($accounts->isNotEmpty())
                        <ul class="mt-4 -ml-2.5 flex flex-wrap gap-1">
                            @foreach ($accounts as $account)
                                <li>
                                    <a href="{{ $account['url'] }}" rel="noopener" aria-label="{{ $account['label'] }}" class="inline-flex size-11 items-center justify-center rounded-full text-navy-line transition-colors duration-200 hover:bg-white/10 hover:text-gold-light">
                                        <x-icon :name="$account['icon']" class="size-6" />
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            <div class="mt-14 border-t border-navy pt-8">
                @if (filled($publicBenefitText))
                    <p class="max-w-3xl text-sm text-navy-line">Kamu yararına çalışan dernek.</p>
                @endif
                <div class="mt-4 flex flex-col gap-4 text-sm md:flex-row md:items-center md:justify-between md:gap-8">
                    <p class="text-navy-line">© {{ now('Europe/Istanbul')->year }} {{ $footer->copyright_holder }}@if (filled($footer->footer_text)) · {{ $footer->footer_text }}@endif</p>
                    @if ($footerFlat->isNotEmpty())
                        <nav aria-label="Yasal bağlantılar">
                            <ul class="flex flex-wrap gap-x-6">
                                @foreach ($footerFlat as $item)
                                    <li><a href="{{ $item->url }}" class="inline-flex min-h-11 min-w-11 items-center text-navy-line transition-colors duration-200 hover:text-white hover:underline hover:decoration-gold hover:decoration-2 hover:underline-offset-4">{{ $item->label }}</a></li>
                                @endforeach
                            </ul>
                        </nav>
                    @endif
                </div>
            </div>
        </div>
    </footer>
</body>
</html>
