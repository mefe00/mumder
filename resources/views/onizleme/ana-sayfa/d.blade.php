{{--
    Home page direction D, "Sıcak Kurumsal" (local preview, /_onizleme/ana-sayfa/d). A full HTML document with its own
    header and footer. Navy #003366, a warm gold accent, light grounds (paper, sky, sand) that change from section to
    section; 12 to 24 px corners; layered navy-tinted shadows. Source Serif 4 for headings, Inter for text.
    Patterns taken from reference sites, adapted: Harvard (framed hero picture on a brand ground, split rows, news beside
    events), Stanford (warm welcome sentence, dark band), Obama Foundation (small round photos inside the sentence, coloured
    tiles, a thick bar above titles), UW ("by the numbers" on navy, photo mosaic), Cambridge (round portraits), Rhodes (logos
    on white cards), TEV (quick action tiles), Marmara University (navy with a warm accent, large event dates).
    Behaviour reuses the existing Alpine components: slider (hero), disclosure (menus), mobileMenu (drawer), and the two
    components written for direction A that are generic: yonAHeader (scroll state of the header) and yonAHeroDots (dots with
    progress bars). No script of its own.
    Markup is written here instead of with <x-site-header> / <x-slider> etc.: those are styled for the white, flat theme
    and cannot sit transparent on a photograph.
--}}
@php
    use Illuminate\Support\Facades\Storage;

    $buttons = $headerMenu->filter(fn ($node) => $node->isButton)->values();
    $links = $headerMenu->reject(fn ($node) => $node->isButton)->values();

    $hasSlider = ($sections['slider'] ?? false) && $slides->isNotEmpty();
    $slideCount = $slides->count();

    // One look for the text links with an arrow, the section headings, the page width and the buttons.
    $more = 'group inline-flex min-h-11 items-center gap-2 font-semibold text-navy transition-colors duration-200 hover:text-gold-deep';
    $moreDark = 'group inline-flex min-h-11 items-center gap-2 font-semibold text-gold-light transition-colors duration-200 hover:text-white';
    $h2 = 'mt-4 font-serif text-3xl font-semibold text-navy';
    $h2Dark = 'mt-4 font-serif text-3xl font-semibold text-white';
    $wrap = 'mx-auto w-full max-w-content px-6 lg:px-8';
    $card = 'rounded-lg bg-white shadow-card ring-1 ring-line-cool d-lift';

    $gold = 'inline-flex min-h-12 items-center justify-center gap-2 rounded-full bg-gold px-6 font-semibold text-navy-deep transition-[background-color,box-shadow,scale] duration-200 hover:bg-gold-light hover:shadow-card active:scale-98 md:px-8';
    $ghost = 'inline-flex min-h-12 items-center justify-center gap-2 rounded-full border-2 border-white/80 px-6 font-semibold text-white transition-[background-color,color,scale] duration-200 hover:border-white hover:bg-white hover:text-navy active:scale-98 md:px-8';

    $logoImageDark = filled($general->logo_path) ? Storage::disk('public')->url($general->logo_path) : null;
    $logoImageLight = filled($general->logo_light_path) ? Storage::disk('public')->url($general->logo_light_path) : null;

    // Photo slots. The preview data holds a truncated upload (storage/240, flat grey in its lower part), thumbnails of 150 px and a
    // few text posters: keep only photographs of at least 700 px wide, landscape ones for the wide slots, portrait ones for the tall slot.
    $dimensions = function (string $url): array {
        $file = public_path((string) parse_url($url, PHP_URL_PATH));
        $size = is_file($file) ? @getimagesize($file) : false;

        return $size ? [$size[0], $size[1], md5_file($file)] : [1200, 800, $url];
    };
    $usable = collect($galleryPhotos)
        ->reject(fn (array $photo): bool => str_contains($photo['url'], '/storage/240/'))
        ->map(fn (array $photo): array => $photo + ['dim' => $dimensions($photo['url'])])
        ->filter(fn (array $photo): bool => $photo['dim'][0] >= 700)
        ->unique(fn (array $photo): string => $photo['dim'][2])
        ->values();
    $landscape = $usable->filter(fn (array $photo): bool => $photo['dim'][0] >= $photo['dim'][1])->values();
    $portrait = $usable->filter(fn (array $photo): bool => $photo['dim'][0] < $photo['dim'][1])->values();
    // Neighbouring tiles must not show the same gallery: take the next photograph whose gallery differs from the last one taken.
    $spread = function ($photos): array {
        $rest = $photos->all();
        $ordered = [];

        while ($rest !== []) {
            $last = $ordered === [] ? null : end($ordered)['galleryTitle'];
            $key = array_key_first(array_filter($rest, fn (array $photo): bool => $photo['galleryTitle'] !== $last)) ?? array_key_first($rest);
            $ordered[] = $rest[$key];
            unset($rest[$key]);
        }

        return $ordered;
    };
    $wide = collect($spread($landscape));
    // Bento order: big, small, TALL, small, wide, small, small. Landscape photographs take the wide slots, portrait ones the tall slot
    // and the last small one; when a kind runs out, the other kind fills in.
    $pools = ['L' => $wide->all(), 'P' => $portrait->all()];
    $mosaic = collect(['L', 'L', 'P', 'L', 'L', 'L', 'P'])->map(function (string $kind) use (&$pools) {
        $from = $pools[$kind] !== [] ? $kind : ($kind === 'L' ? 'P' : 'L');

        return array_shift($pools[$from]);
    })->filter()->values();
    $pick = fn (int $index): ?array => $wide->isEmpty() ? null : $wide[$index % $wide->count()];
    // The three round photographs of the welcome sentence show three different things: people meeting, scholarship students, the university.
    $byTitle = fn (string $needle, int $fallback): ?array => $usable->first(fn (array $photo): bool => mb_stripos($photo['galleryTitle'], $needle) !== false) ?? $pick($fallback);
    $pillPhotos = collect([$byTitle('Aynı Sofrada', 1), $byTitle('Öğrencileriyle', 3), $byTitle('Rektörlüğüne', 4)])->filter()->values();
    $statsPhoto = $pick(2);
    $bandPhoto = $pick(5);

    $quick = [
        ['Burs Başvurusu', 'İhtiyaç sahibi öğrencilerimize eğitim hayatlarında destek sağlıyoruz.', '/burs/burs-basvurusu', 'navy'],
        ['Üye Ol', 'Mezunlar topluluğunun bir parçası olun, ağımızdan yararlanın.', '/uye-ol', 'gold'],
        ['Etkinlikler', 'Geziler, buluşmalar ve seminerlerle bir araya geliyoruz.', '/faaliyetler/etkinlikler', 'sky'],
        ['Destek Ol', 'Bağışınızla yeni burslara ve projelere ortak olun.', '/destek-ol', 'sand'],
    ];
    // Tile tones: ground, title, text, round arrow badge.
    $tones = [
        'navy' => ['bg-navy text-white', 'text-white', 'text-navy-line', 'bg-white/15 text-white group-hover:bg-gold group-hover:text-navy-deep'],
        'gold' => ['bg-gold text-navy-deep', 'text-navy-deep', 'text-navy-deep', 'bg-navy-deep/10 text-navy-deep group-hover:bg-navy-deep group-hover:text-gold-light'],
        'sky' => ['bg-sky text-navy', 'text-navy', 'text-ink-muted', 'bg-navy/10 text-navy group-hover:bg-navy group-hover:text-white'],
        'sand' => ['bg-sand text-navy', 'text-navy', 'text-ink-muted', 'bg-gold/25 text-navy group-hover:bg-navy group-hover:text-white'],
    ];

    $statItems = $stats !== []
        ? collect($stats)->map(fn (array $stat): array => ['label' => $stat['label'], 'value' => $stat['value'].($stat['suffix'] ?? '')])->all()
        : array_map(fn (): array => ['label' => 'Rakam girilecek', 'value' => '—'], range(1, 4));
    $statsPlaceholder = $stats === [];

    // Latest posts: one featured, two cards beside it, the rest as a plain list under the events.
    $featured = $latestPosts->first();
    $cardPosts = $latestPosts->slice(1, 2)->values();
    $listPosts = $latestPosts->slice(3, 4)->values();

    // Service tiles cycle navy, sky, sand, white.
    $serviceTones = [
        ['bg-navy text-white', 'text-gold-light', 'text-white', 'text-navy-line'],
        ['bg-sky text-navy', 'text-gold-deep', 'text-navy', 'text-ink-muted'],
        ['bg-sand text-navy', 'text-gold-deep', 'text-navy', 'text-ink-muted'],
        ['bg-white text-navy ring-2 ring-navy', 'text-gold-deep', 'text-navy', 'text-ink-muted'],
    ];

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
    <title>Yön D · Sıcak Kurumsal · Ana sayfa | MÜMDER</title>
    @vite(['resources/css/onizleme/ana-sayfa-d.css', 'resources/js/site.js'])
    {{-- Without scripts the header cannot turn solid on scroll: it stays white with dark text. --}}
    <noscript><style>.d-header{background:var(--color-white);box-shadow:var(--shadow-header);color:var(--color-ink)}.d-header [data-header-ink]{color:var(--color-ink)}</style></noscript>
</head>
<body class="min-h-dvh overflow-x-clip">
    <a href="#icerik" class="sr-only rounded-md bg-navy px-4 py-3 font-semibold text-white focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-50">İçeriğe atla</a>

    {{-- ============================== Header ============================== --}}
    <header x-data="yonAHeader" x-bind="root" data-scrolled="false" class="d-header group/header fixed inset-x-0 top-0 z-40 text-white data-[scrolled=true]:text-ink">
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
                                        <div id="{{ $panelId }}" x-bind="panel" x-cloak data-surface="light" class="absolute inset-x-0 top-full z-50 flex justify-center pt-2">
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
                                                    <div data-surface="dark" class="d-navy-ground flex w-72 shrink-0 flex-col justify-center p-8 text-white">
                                                        <span aria-hidden="true" class="d-bar"></span>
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
                                        <div id="{{ $panelId }}" x-bind="panel" x-cloak data-surface="light" class="absolute top-full left-0 z-50 pt-2">
                                            <ul class="min-w-64 rounded-xl border border-line bg-white py-2 text-ink shadow-panel">
                                                @if ($ownLink)
                                                    <li class="mb-1 border-b border-line pb-1">
                                                        <a href="{{ $node->url }}" class="flex min-h-11 items-center gap-2 px-5 text-base font-semibold text-navy transition-colors duration-200 hover:bg-sky hover:text-gold-deep">
                                                            {{ $node->label }} sayfası
                                                            <x-icon name="arrow-right" class="size-4" />
                                                        </a>
                                                    </li>
                                                @endif
                                                @foreach ($node->children as $child)
                                                    <li>
                                                        @if ($child->url)
                                                            <a href="{{ $child->url }}" class="flex min-h-11 items-center px-5 text-base transition-colors duration-200 hover:bg-sky hover:text-navy">{{ $child->label }}</a>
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
                                'inline-flex min-h-12 items-center justify-center rounded-full px-3 text-menu font-semibold whitespace-nowrap transition-colors duration-200 xl:px-6',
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
                        <a href="{{ $primary->url }}" class="inline-flex min-h-11 items-center justify-center rounded-full bg-gold px-4 text-sm font-semibold whitespace-nowrap text-navy-deep transition-colors duration-200 hover:bg-gold-light">{{ $primary->label }}</a>
                    @endif

                    <button type="button" x-ref="opener" x-bind="opener" aria-expanded="false" aria-controls="mobil-menu" data-header-ink class="inline-flex min-h-11 items-center gap-2 rounded-full border border-white/70 px-3 text-sm font-semibold text-white transition-colors duration-200 group-data-[scrolled=true]/header:border-navy group-data-[scrolled=true]/header:text-navy sm:px-4">
                        <x-icon name="menu" />
                        <span class="max-xs:sr-only">Menü</span>
                    </button>

                    <div id="mobil-menu" x-ref="drawer" x-bind="drawer" x-cloak data-surface="light" role="dialog" aria-modal="true" aria-label="Menü" class="fixed inset-0 z-50 overflow-y-auto overscroll-contain bg-paper text-ink">
                        <div class="{{ $wrap }} flex min-h-full flex-col">
                            <div class="flex h-(--header-h) shrink-0 items-center justify-between gap-4">
                                <a href="/" aria-label="MÜMDER ana sayfa" class="inline-flex min-h-11 items-center font-serif text-2xl font-semibold tracking-wide text-navy md:text-3xl">MÜMDER</a>
                                <button type="button" x-ref="close" x-bind="closer" data-drawer-close class="inline-flex min-h-11 items-center gap-2 rounded-full border border-navy px-4 font-semibold text-navy transition-colors duration-200 hover:bg-navy hover:text-white">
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
                                        'inline-flex min-h-12 w-full items-center justify-center rounded-full px-6 font-semibold transition-colors duration-200 sm:flex-1',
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

        {{-- ============================== Hero: the framed, sliding news ============================== --}}
        @if ($hasSlider)
            <section data-hero-slider data-surface="dark" x-data="slider" x-bind="region" aria-roledescription="carousel" aria-label="Öne çıkan haberler" class="d-hero-ground relative text-white">
                <div :aria-live="live" aria-live="off">
                    @foreach ($slides as $post)
                        @php
                            $day = $post->published_at?->timezone('Europe/Istanbul');
                            $cover = $post->coverUrl();
                        @endphp
                        <div data-slide role="group" aria-roledescription="slide" aria-label="{{ $loop->iteration }} / {{ $slideCount }}" @if (! $loop->first) hidden @endif class="d-hero-slide">
                            <div class="{{ $wrap }}">
                                <div class="grid items-center gap-8 lg:grid-cols-12 lg:gap-10">
                                    <div class="min-w-0 {{ $cover ? 'lg:col-span-5' : 'lg:col-span-9' }}">
                                        @if ($day)
                                            <p class="flex items-center gap-4 text-sm font-semibold tracking-wide text-gold-light">
                                                <span aria-hidden="true" class="d-bar"></span>
                                                <time datetime="{{ $day->toDateString() }}">{{ $day->translatedFormat('j F Y') }}</time>
                                            </p>
                                        @endif

                                        <h2 class="mt-4 line-clamp-4 font-serif text-display font-semibold break-words text-white">{{ $post->title }}</h2>

                                        @if (filled($post->excerptText()))
                                            <p class="mt-5 hidden max-w-xl line-clamp-3 text-lg text-white md:block lg:line-clamp-2">{{ $post->excerptText() }}</p>
                                        @endif

                                        <div class="mt-8 flex flex-wrap gap-3">
                                            <a href="{{ $post->url() }}" class="{{ $gold }}">
                                                Haberi oku<span class="sr-only">: {{ $post->title }}</span>
                                                <x-icon name="arrow-right" class="size-5" />
                                            </a>
                                            <a href="/medya/haberler" class="{{ $ghost }}">Tüm haberler</a>
                                        </div>
                                    </div>

                                    @if ($cover)
                                        {{-- The cover whole, never cropped, in a white frame; the same cover blurred fills the frame and the hero behind it. --}}
                                        <div class="mx-auto w-full max-w-xl max-lg:order-first lg:col-span-7 lg:max-w-none">
                                            <div class="d-media aspect-16/10 rounded-xl ring-2 ring-white/60 shadow-frame">
                                                <x-image :src="$cover" alt="" class="d-media-blur d-media-tint" />
                                                <x-image :src="$cover" :srcset="$post->coverSrcset()" sizes="(min-width: 64rem) 44rem, (min-width: 36rem) 36rem, 100vw" :alt="(string) $post->cover_alt" :redundant-with="$post->title" :eager="$loop->first" class="d-media-main" />
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            @if ($cover)
                                <x-image :src="$cover" alt="" :eager="false" class="d-hero-blur" />
                            @endif
                            <div aria-hidden="true" class="d-hero-veil"></div>
                        </div>
                    @endforeach
                </div>

                @if ($slideCount > 1)
                    {{-- Controls: pause, the dots with their progress bars, previous and next. Hidden until scripts run: without them nothing moves. --}}
                    <div x-cloak data-slider-controls class="pointer-events-none absolute inset-x-0 bottom-10 z-20 lg:bottom-12">
                        <div class="{{ $wrap }}">
                            <div class="flex items-center justify-between gap-4">
                                <div class="pointer-events-auto inline-flex items-center gap-1">
                                    <button type="button" x-show="canAutoplay" :aria-label="toggleLabel" aria-label="Durdur" @click="toggle" class="inline-flex size-11 shrink-0 items-center justify-center rounded-full border border-white/70 bg-navy-deep/60 text-white transition-colors duration-200 hover:border-white hover:bg-white hover:text-navy">
                                        <span x-show="playing"><x-icon name="pause" class="size-4" /></span>
                                        <span x-show="stopped" x-cloak><x-icon name="play" class="size-4" /></span>
                                    </button>

                                    <div x-data="yonAHeroDots" data-running="false" class="d-dots flex items-center" role="group" aria-label="Haber seçimi">
                                        @foreach ($slides as $post)
                                            <button type="button" data-dot data-index="{{ $loop->index }}" @click="go" aria-current="{{ $loop->first ? 'true' : 'false' }}" aria-label="{{ $loop->iteration }}. haber: {{ $post->title }}" class="d-dot flex h-11 w-11 items-center transition-[width] duration-200 aria-[current=true]:w-14 sm:aria-[current=true]:w-20">
                                                <span class="relative block h-1.5 w-full overflow-hidden rounded-full bg-white/45">
                                                    <span class="d-dot-fill absolute inset-0 bg-gold-light"></span>
                                                </span>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="pointer-events-auto hidden items-center gap-2 sm:inline-flex">
                                    <button type="button" @click="prev" aria-label="Önceki haber" class="inline-flex size-11 items-center justify-center rounded-full border border-white/70 bg-navy-deep/60 text-white transition-colors duration-200 hover:border-white hover:bg-white hover:text-navy">
                                        <x-icon name="arrow-left" class="size-5" />
                                    </button>
                                    <button type="button" @click="next" aria-label="Sonraki haber" class="inline-flex size-11 items-center justify-center rounded-full border border-white/70 bg-navy-deep/60 text-white transition-colors duration-200 hover:border-white hover:bg-white hover:text-navy">
                                        <x-icon name="arrow-right" class="size-5" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </section>
        @else
            <div class="d-hero-ground d-hero-slide" aria-hidden="true"></div>
        @endif

        {{-- ============================== Karşılama ve hızlı erişim ============================== --}}
        <section aria-label="Karşılama" class="d-sheet bg-paper pt-16 md:pt-24">
            <div class="{{ $wrap }}">
                <span aria-hidden="true" class="d-bar"></span>
                {{-- Draft wording: needs the association's approval. The three round photographs are decorative. --}}
                <p class="mt-6 max-w-6xl font-serif text-statement leading-snug font-normal text-balance text-navy">
                    Marmara’nın mezunlarını
                    @if ($pillPhotos->has(0))<x-image :src="$pillPhotos[0]['url']" :srcset="$pillPhotos[0]['srcset']" sizes="8rem" alt="" class="mx-1 inline-block h-12 w-20 rounded-full object-cover align-middle shadow-card ring-2 ring-white md:h-16 md:w-28 lg:h-18 lg:w-32" />@endif
                    buluşturuyor, öğrencilerine
                    @if ($pillPhotos->has(1))<x-image :src="$pillPhotos[1]['url']" :srcset="$pillPhotos[1]['srcset']" sizes="8rem" alt="" class="mx-1 inline-block h-12 w-20 rounded-full object-cover align-middle shadow-card ring-2 ring-white md:h-16 md:w-28 lg:h-18 lg:w-32" />@endif
                    burs veriyor, üniversitemize
                    @if ($pillPhotos->has(2))<x-image :src="$pillPhotos[2]['url']" :srcset="$pillPhotos[2]['srcset']" sizes="8rem" alt="" class="mx-1 inline-block h-12 w-20 rounded-full object-cover align-middle shadow-card ring-2 ring-white md:h-16 md:w-28 lg:h-18 lg:w-32" />@endif
                    değer katıyoruz.
                </p>
            </div>
        </section>

        <section aria-labelledby="hizli-erisim" class="bg-paper pt-12 pb-16 md:pt-16 md:pb-24">
            <div class="{{ $wrap }}">
                <h2 id="hizli-erisim" class="sr-only">Hızlı erişim</h2>
                <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4 xl:gap-5">
                    @foreach ($quick as [$title, $text, $href, $tone])
                        @php [$ground, $titleTone, $textTone, $badge] = $tones[$tone]; @endphp
                        <li class="flex">
                            <a href="{{ $href }}" class="group flex min-h-56 w-full flex-col rounded-lg p-7 shadow-card ring-1 ring-line-cool/60 d-lift active:scale-98 {{ $ground }}">
                                <span class="font-serif text-xl font-semibold {{ $titleTone }}">{{ $title }}</span>
                                <span class="mt-3 text-base {{ $textTone }}">{{ $text }}</span>
                                <span aria-hidden="true" class="mt-auto flex size-11 items-center justify-center self-end rounded-full transition-colors duration-200 {{ $badge }}">
                                    <x-icon name="arrow-right" class="d-nudge size-5" />
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        {{-- ============================== Sayılarla MÜMDER ============================== --}}
        <section aria-labelledby="sayilarla" data-surface="dark" class="d-sheet d-navy-ground relative isolate overflow-hidden py-16 text-white md:py-24">
            @if ($statsPhoto)
                <x-image :src="$statsPhoto['url']" :srcset="$statsPhoto['srcset']" sizes="100vw" alt="" class="d-stats-photo" />
            @endif

            <div class="{{ $wrap }}">
                <div class="flex flex-wrap items-center gap-x-5 gap-y-3">
                    <div>
                        <span aria-hidden="true" class="d-bar"></span>
                        <h2 id="sayilarla" class="{{ $h2Dark }}">Sayılarla MÜMDER</h2>
                    </div>
                    @if ($statsPlaceholder)
                        <p class="mt-6 rounded-full border border-gold-light px-4 py-1 text-sm font-semibold text-gold-light">Örnek</p>
                    @endif
                </div>

                <dl class="mt-12 grid grid-cols-2 gap-x-6 gap-y-10 lg:mt-16 lg:grid-cols-4 lg:gap-x-10">
                    @foreach ($statItems as $stat)
                        <div class="flex min-w-0 flex-col-reverse justify-end gap-3 rounded-lg bg-white/7 p-6 ring-1 ring-white/15 lg:p-8">
                            <dt class="text-base text-navy-line">{{ $stat['label'] }}</dt>
                            <dd @class(['font-serif font-semibold break-words text-gold-light', 'text-glyph' => $statsPlaceholder, 'text-figure' => ! $statsPlaceholder])>{{ $stat['value'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </section>

        {{-- ============================== Haberler + Etkinlikler ============================== --}}
        @if (($sections['latest_news'] ?? false) && $featured)
            @php $featuredDay = $featured->published_at?->timezone('Europe/Istanbul'); @endphp
            <section aria-labelledby="son-haberler" class="d-sheet bg-white py-16 md:py-24">
                <div class="{{ $wrap }}">
                    <div class="grid gap-x-12 gap-y-16 lg:grid-cols-12">
                        {{-- News: the featured story beside its picture, then two cards --}}
                        <div class="min-w-0 lg:col-span-8">
                            <div class="mb-8 flex flex-wrap items-end justify-between gap-x-4 gap-y-2 md:mb-10">
                                <div>
                                    <span aria-hidden="true" class="d-bar"></span>
                                    <h2 id="son-haberler" class="{{ $h2 }}">Son Haberler</h2>
                                </div>
                                <a href="/medya/haberler" class="{{ $more }} shrink-0">
                                    <span class="d-link">Tüm haberler</span>
                                    <x-icon name="arrow-right" class="d-nudge size-5" />
                                </a>
                            </div>

                            <div class="@container">
                                <article class="group relative grid overflow-hidden {{ $card }} @2xl:grid-cols-5">
                                    <div class="d-media aspect-16/10 @2xl:col-span-3 @2xl:aspect-auto @2xl:min-h-80">
                                        @if ($featured->coverUrl())
                                            <x-image :src="$featured->coverUrl()" alt="" class="d-media-blur" />
                                            <x-image :src="$featured->coverUrl()" :srcset="$featured->coverSrcset()" sizes="(min-width: 64rem) 28rem, 100vw" :alt="(string) $featured->cover_alt" :redundant-with="$featured->title" class="d-media-main d-zoom" />
                                        @endif
                                        @if ($featuredDay)
                                            <time datetime="{{ $featuredDay->toDateString() }}" class="absolute top-4 left-4 rounded-full bg-white px-4 py-1 text-sm font-semibold text-navy shadow-card">{{ $featuredDay->translatedFormat('j F Y') }}</time>
                                        @endif
                                    </div>
                                    <div class="flex flex-col justify-center p-7 @2xl:col-span-2 @2xl:p-8">
                                        <h3 class="font-serif text-2xl font-semibold text-navy">
                                            <a href="{{ $featured->url() }}" class="line-clamp-4 d-stretch hover:text-gold-deep">{{ $featured->title }}</a>
                                        </h3>
                                        @if (filled($featured->excerptText()))
                                            <p class="mt-4 line-clamp-3 text-base text-ink-muted">{{ $featured->excerptText() }}</p>
                                        @endif
                                        <span aria-hidden="true" class="mt-6 inline-flex items-center gap-2 font-semibold text-navy group-hover:text-gold-deep">
                                            Haberi oku
                                            <x-icon name="arrow-right" class="d-nudge size-5" />
                                        </span>
                                    </div>
                                </article>
                            </div>

                            @if ($cardPosts->isNotEmpty())
                                <ul class="mt-6 grid gap-6 sm:grid-cols-2">
                                    @foreach ($cardPosts as $post)
                                        @php $day = $post->published_at?->timezone('Europe/Istanbul'); @endphp
                                        <li class="flex @container">
                                            <article class="group relative flex w-full flex-col overflow-hidden {{ $card }}">
                                                <div class="d-media aspect-16/10">
                                                    @if ($post->coverUrl())
                                                        <x-image :src="$post->coverUrl()" alt="" class="d-media-blur" />
                                                        <x-image :src="$post->coverUrl()" :srcset="$post->coverSrcset()" sizes="(min-width: 64rem) 22rem, (min-width: 40rem) 45vw, 100vw" :alt="(string) $post->cover_alt" :redundant-with="$post->title" class="d-media-main d-zoom" />
                                                    @endif
                                                </div>
                                                <div class="flex flex-1 flex-col p-6">
                                                    @if ($day)
                                                        <p><time datetime="{{ $day->toDateString() }}" class="text-sm font-semibold text-gold-deep">{{ $day->translatedFormat('j F Y') }}</time></p>
                                                    @endif
                                                    <h3 class="mt-2 font-serif text-xl font-semibold text-navy">
                                                        <a href="{{ $post->url() }}" class="line-clamp-3 d-stretch hover:text-gold-deep">{{ $post->title }}</a>
                                                    </h3>
                                                </div>
                                            </article>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>

                        {{-- Events: a large date box, the title and the place; the rest of the news as a plain list --}}
                        <div class="min-w-0 lg:col-span-4">
                            <div class="mb-8 md:mb-10">
                                <span aria-hidden="true" class="d-bar"></span>
                                <h2 id="etkinlikler" class="{{ $h2 }}">Etkinlikler</h2>
                            </div>

                            <div class="rounded-xl bg-sky p-6 md:p-8">
                                @if (count($events) > 0)
                                    <ul class="divide-y divide-navy/15">
                                        @foreach ($events as $event)
                                            @php $start = $event['startsAt']->copy()->timezone('Europe/Istanbul'); @endphp
                                            <li class="flex gap-5 py-6 first:pt-0 last:pb-0">
                                                <time datetime="{{ $start->toDateString() }}" class="flex size-24 shrink-0 flex-col items-center justify-center rounded-lg bg-navy text-center text-white shadow-card">
                                                    <span class="font-serif text-day font-semibold">{{ $start->format('j') }}</span>
                                                    <span class="mt-1 text-sm font-semibold text-gold-light">{{ $start->translatedFormat('F') }}</span>
                                                </time>
                                                <div class="min-w-0">
                                                    @unless ($event['upcoming'])
                                                        <p class="text-sm font-semibold text-gold-deep">Geçmiş etkinlik · {{ $start->format('Y') }}</p>
                                                    @endunless
                                                    <h3 class="font-serif text-xl font-semibold text-navy">{{ $event['title'] }}</h3>
                                                    @if ($event['location'])
                                                        <p class="mt-1 text-base text-ink-muted">{{ $event['location'] }}</p>
                                                    @endif
                                                </div>
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <p class="text-base text-ink-muted">Yaklaşan etkinlikler burada yer alacak.</p>
                                @endif

                                <a href="/faaliyetler/etkinlikler" class="{{ $more }} mt-6">
                                    <span class="d-link">Tüm etkinlikler</span>
                                    <x-icon name="arrow-right" class="d-nudge size-5" />
                                </a>
                            </div>

                            @if ($listPosts->isNotEmpty())
                                <h2 class="mt-12 font-serif text-xl font-semibold text-navy">Diğer haberler</h2>
                                <ul class="mt-3 divide-y divide-line-cool border-t-2 border-navy">
                                    @foreach ($listPosts as $post)
                                        @php $day = $post->published_at?->timezone('Europe/Istanbul'); @endphp
                                        <li class="d-row group relative py-4">
                                            @if ($day)
                                                <p><time datetime="{{ $day->toDateString() }}" class="text-sm font-semibold text-gold-deep">{{ $day->translatedFormat('j F Y') }}</time></p>
                                            @endif
                                            <p class="font-serif text-lg font-semibold text-navy">
                                                <a href="{{ $post->url() }}" class="d-stretch group-hover:text-gold-deep">{{ $post->title }}</a>
                                            </p>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- ============================== Fotoğraflarla MÜMDER: bento mosaic ============================== --}}
        @if ($mosaic->count() >= 6)
            @php
                // Tile shapes (same in the 2-column phone grid and the 4-column grid from 768 px): big, small, tall, small, wide, small, small.
                $shapes = ['col-span-2 row-span-2', '', 'row-span-2', '', 'col-span-2', $mosaic->count() === 6 ? 'col-span-2' : '', ''];
            @endphp
            <section aria-labelledby="galeri" class="d-sheet bg-sand py-16 md:py-24">
                <div class="{{ $wrap }}">
                    <div class="mb-8 flex flex-wrap items-end justify-between gap-x-4 gap-y-2 md:mb-12">
                        <div>
                            <span aria-hidden="true" class="d-bar"></span>
                            <h2 id="galeri" class="{{ $h2 }}">Fotoğraflarla MÜMDER</h2>
                        </div>
                        <a href="/medya/galeri" class="{{ $more }} shrink-0">
                            <span class="d-link">Galeriye git</span>
                            <x-icon name="arrow-right" class="d-nudge size-5" />
                        </a>
                    </div>

                    <ul class="d-bento grid grid-flow-dense grid-cols-2 gap-3 md:grid-cols-4 md:gap-4">
                        @foreach ($mosaic as $photo)
                            <li class="{{ $shapes[$loop->index] ?? '' }} group relative min-h-0 overflow-hidden rounded-lg bg-navy-dark shadow-card">
                                <x-image
                                    :src="$photo['url']"
                                    :srcset="$photo['srcset']"
                                    :sizes="$loop->first ? '(min-width: 48rem) 38rem, 100vw' : '(min-width: 48rem) 19rem, 50vw'"
                                    :alt="$photo['alt']"
                                    :redundant-with="$photo['galleryTitle']"
                                    class="d-zoom size-full object-cover object-center"
                                />
                                <div class="d-caption-shade absolute inset-x-0 bottom-0 px-4 pt-10 pb-3"><p class="line-clamp-2 text-xs font-semibold text-white md:text-sm">{{ $photo['galleryTitle'] }}</p></div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        {{-- ============================== Neler Sunuyoruz ============================== --}}
        @if ($services !== [])
            <section aria-labelledby="neler-sunuyoruz" class="d-sheet bg-white py-16 md:py-24">
                <div class="{{ $wrap }}">
                    <div class="mb-8 md:mb-12">
                        <span aria-hidden="true" class="d-bar"></span>
                        <h2 id="neler-sunuyoruz" class="{{ $h2 }}">Neler Sunuyoruz</h2>
                    </div>

                    <ol class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 lg:gap-5">
                        @foreach ($services as $service)
                            @php [$ground, $numTone, $titleTone, $textTone] = $serviceTones[$loop->index % 4]; @endphp
                            <li class="flex @container">
                                <div class="group relative flex w-full flex-col rounded-lg p-7 shadow-card d-lift {{ $ground }}">
                                    <span aria-hidden="true" class="font-serif text-numeral font-semibold {{ $numTone }}">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                    <h3 class="mt-4 font-serif text-xl font-semibold {{ $titleTone }}">
                                        @if (filled($service['link']))
                                            <a href="{{ $service['link'] }}" class="d-stretch">{{ $service['title'] }}</a>
                                        @else
                                            {{ $service['title'] }}
                                        @endif
                                    </h3>
                                    <p class="mt-3 text-base {{ $textTone }}">{{ $service['description'] }}</p>
                                    @if (filled($service['link']))
                                        <span aria-hidden="true" class="mt-auto inline-flex items-center gap-2 pt-5 font-semibold {{ $titleTone }}">
                                            Ayrıntılar
                                            <x-icon name="arrow-right" class="d-nudge size-5" />
                                        </span>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </section>
        @endif

        {{-- ============================== Başkan'dan Mesaj: a split row ============================== --}}
        @if ($president)
            <section aria-labelledby="baskandan-mesaj" class="d-sheet bg-sky py-16 md:py-24">
                <div class="{{ $wrap }}">
                    <div class="grid items-center gap-12 lg:grid-cols-12 lg:gap-20">
                        {{-- A portrait card with a gold block pushed out behind it --}}
                        <div class="relative mx-auto w-full max-w-sm pr-4 pb-4 lg:col-span-5 lg:max-w-none lg:pr-6 lg:pb-6">
                            <div aria-hidden="true" class="absolute top-6 right-0 bottom-0 left-6 rounded-xl bg-gold lg:top-8 lg:left-8"></div>
                            <div class="relative aspect-4/5 overflow-hidden rounded-xl bg-navy-dark shadow-lift">
                                @if (filled($president['photoUrl']))
                                    <x-image :src="$president['photoUrl']" sizes="(min-width: 64rem) 30rem, 24rem" :alt="$president['name'].', '.$president['title']" class="d-portrait-zoom size-full object-cover" />
                                @else
                                    <div aria-hidden="true" class="d-hero-ground flex size-full items-center justify-center font-serif text-glyph font-semibold text-gold-light"><x-initials :name="$president['name']" /></div>
                                @endif
                            </div>
                        </div>

                        <figure class="lg:col-span-7">
                            <span aria-hidden="true" class="d-bar"></span>
                            <h2 id="baskandan-mesaj" class="{{ $h2 }}">Başkan'dan Mesaj</h2>
                            <blockquote class="mt-6">
                                <span aria-hidden="true" class="block h-16 font-serif text-glyph font-semibold text-gold md:h-20">“</span>
                                <p class="font-serif text-quote text-navy">{{ $president['quote'] }}</p>
                            </blockquote>
                            <figcaption class="mt-8 border-t-2 border-gold pt-6">
                                <p class="font-serif text-xl font-semibold text-navy">{{ $president['name'] }}</p>
                                <p class="text-base text-ink-muted">{{ $president['title'] }}</p>
                                @if (filled($president['url']))
                                    <a href="{{ $president['url'] }}" class="{{ $more }} mt-3">
                                        <span class="d-link">Mesajın tamamı</span>
                                        <x-icon name="arrow-right" class="d-nudge size-5" />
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
            <section aria-labelledby="mezunlar" data-surface="dark" class="d-sheet d-navy-ground py-16 text-white md:py-24">
                <div class="{{ $wrap }}">
                    <div class="mb-10 flex flex-wrap items-end justify-between gap-x-4 gap-y-2 md:mb-14">
                        <div>
                            <span aria-hidden="true" class="d-bar"></span>
                            <h2 id="mezunlar" class="{{ $h2Dark }}">Değerli Mezunlarımız</h2>
                        </div>
                        <a href="/mezunlar/degerli-mezunlarimiz" class="{{ $moreDark }} shrink-0">
                            <span class="d-link">Tüm mezunlar</span>
                            <x-icon name="arrow-right" class="d-nudge size-5" />
                        </a>
                    </div>

                    <ul class="grid grid-cols-2 gap-x-4 gap-y-10 md:grid-cols-3 lg:grid-cols-6 lg:gap-x-6">
                        @foreach ($alumni as $person)
                            <li>
                                <article class="group flex flex-col items-center text-center">
                                    <div class="aspect-square w-full max-w-44 overflow-hidden rounded-full ring-2 ring-white/85 ring-offset-4 ring-offset-navy-dark transition-shadow duration-200 group-hover:ring-gold">
                                        <x-image :src="$person['photoUrl']" :srcset="$person['photoSrcset']" sizes="11rem" :alt="$person['photoAlt']" :redundant-with="$person['name']" class="d-zoom size-full object-cover object-top" />
                                    </div>
                                    <h3 class="mt-6 font-serif text-lg font-semibold text-white">{{ $person['name'] }}</h3>
                                    @if (filled($person['title']))
                                        <p class="mt-1 text-sm text-navy-line">{{ $person['title'] }}</p>
                                    @endif
                                </article>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        {{-- ============================== İş birliği kurumları ============================== --}}
        @if (count($partners) > 0)
            <section aria-labelledby="is-birligi" class="d-sheet bg-white py-16 md:py-24">
                <div class="{{ $wrap }}">
                    <div class="mb-8 md:mb-12">
                        <span aria-hidden="true" class="d-bar"></span>
                        <h2 id="is-birligi" class="{{ $h2 }}">İş Birliği Kurumlarımız</h2>
                    </div>

                    <ul class="grid grid-cols-2 gap-3 sm:flex sm:flex-wrap sm:justify-center sm:gap-4">
                        @foreach ($partners as $partner)
                            <li class="flex sm:w-56">
                                @php
                                    $partnerTag = filled($partner['url']) ? 'a' : 'div';
                                @endphp
                                <{{ $partnerTag }} @if (filled($partner['url'])) href="{{ $partner['url'] }}" rel="noopener" @endif class="group flex h-28 w-full items-center justify-center rounded-lg bg-white p-5 shadow-card ring-1 ring-line-cool d-lift">
                                    @if ($partner['logoUrl'])
                                        <img src="{{ $partner['logoUrl'] }}" alt="{{ $partner['logoAlt'] }}" loading="lazy" decoding="async" class="max-h-full max-w-full object-contain opacity-70 grayscale transition-[filter,opacity] duration-200 group-hover:opacity-100 group-hover:grayscale-0">
                                    @else
                                        <span class="text-center font-serif text-lg font-semibold text-navy">{{ $partner['name'] }}</span>
                                    @endif
                                </{{ $partnerTag }}>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        {{-- ============================== Üyelik bandı ============================== --}}
        <section aria-labelledby="uyelik" data-surface="dark" class="d-sheet relative isolate overflow-hidden bg-navy-deep py-20 text-white md:py-28">
            @if ($bandPhoto)
                <x-image :src="$bandPhoto['url']" :srcset="$bandPhoto['srcset']" sizes="100vw" alt="" class="absolute inset-0 -z-20 size-full object-cover object-center" />
            @endif
            <div aria-hidden="true" class="d-band-shade absolute inset-0 -z-10"></div>

            <div class="{{ $wrap }}">
                <div class="max-w-3xl">
                    <span aria-hidden="true" class="d-bar"></span>
                    <h2 id="uyelik" class="mt-4 font-serif text-4xl font-semibold text-white">Aramıza katılın</h2>
                    <p class="mt-5 max-w-xl text-lg text-white">MÜMDER'e üye olun, mezunlar topluluğunun bir parçası olun.</p>
                    <div class="mt-9 flex flex-wrap gap-3">
                        <a href="/uye-ol" class="{{ $gold }}">
                            Üye Ol
                            <x-icon name="arrow-right" class="size-5" />
                        </a>
                        <a href="/destek-ol" class="{{ $ghost }}">Destek Ol</a>
                    </div>
                </div>
            </div>
        </section>

        {{-- ============================== Kamu yararı şeridi ============================== --}}
        @if (filled($publicBenefitText))
            <section aria-labelledby="kamu-yarari" class="d-sheet bg-sand pt-8 pb-14 md:pt-10">
                <div class="{{ $wrap }}">
                    <div class="flex flex-col gap-2 md:flex-row md:items-baseline md:gap-8">
                        <h2 id="kamu-yarari" class="shrink-0 font-sans text-base font-semibold text-gold-deep">Kamu yararına çalışan dernek</h2>
                        <p class="max-w-4xl text-base text-ink-muted">{{ $publicBenefitText }}</p>
                    </div>
                </div>
            </section>
        @endif
    </main>

    {{-- ============================== Footer ============================== --}}
    <footer data-surface="dark" class="d-sheet border-t-2 border-gold bg-navy-deep text-white">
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
                        <span aria-hidden="true" class="d-bar mt-3"></span>
                        <ul class="mt-4">
                            @foreach ($footerColumn->children as $item)
                                <li><a href="{{ $item->url }}" class="inline-flex min-h-11 min-w-11 items-center text-base text-navy-line transition-colors duration-200 hover:text-white hover:underline hover:decoration-gold hover:decoration-2 hover:underline-offset-4">{{ $item->label }}</a></li>
                            @endforeach
                        </ul>
                    </nav>
                @endif

                <nav aria-labelledby="footer-hizli" class="min-w-0">
                    <h2 id="footer-hizli" class="font-serif text-lg font-semibold text-white">Hızlı bağlantılar</h2>
                    <span aria-hidden="true" class="d-bar mt-3"></span>
                    <ul class="mt-4">
                        @foreach ($links->filter(fn ($node) => filled($node->url) && $node->label !== 'Hakkımızda') as $item)
                            <li><a href="{{ $item->url }}" class="inline-flex min-h-11 min-w-11 items-center text-base text-navy-line transition-colors duration-200 hover:text-white hover:underline hover:decoration-gold hover:decoration-2 hover:underline-offset-4">{{ $item->label }}</a></li>
                        @endforeach
                    </ul>
                </nav>

                <div class="min-w-0">
                    <h2 class="font-serif text-lg font-semibold text-white">İletişim</h2>
                    <span aria-hidden="true" class="d-bar mt-3"></span>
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
