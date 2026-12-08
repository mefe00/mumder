{{--
    Home page (backend contract: App\Support\HomeContent::pageData(); design: direction D "Sıcak Kurumsal" with the header and the
    hero of C and the dark photo band of A, SPEC §4 and §5).

    $slides             Collection<int, Post>   slider posts (empty when the slider is off)
    $latestPosts        Collection<int, Post>   latest posts, without the slider ones (five)
    $stats              array<int, array{label, value, suffix}>
    $services           array<int, array{title, description, link}>
    $president          ?array{name, title, quote, photoUrl, url}
    $publicBenefitText  ?string
    $galleryPhotos      array<int, array{url, srcset, alt, galleryTitle, galleryUrl}>
    $alumni             array<int, array{name, title, photoUrl, photoSrcset, photoAlt}>
    $events             array<int, array{title, startsAt, endsAt, location, imageUrl, imageSrcset, imageAlt, upcoming}>
    $partners           array<int, array{name, logoUrl, logoAlt, url}>
    $quickLinks         array<int, array{title, description, url}>
    $sections           array<string, bool>     visibility switches (HomepageSettings::SECTIONS)

    A section is printed only when it is switched on and has data; each carries data-section="<key>" (the event card of the hero
    carries "events"). Order: hero (the sliding news beside the latest event) · welcome sentence and quick access · Sayılarla MÜMDER
    (navy) · news beside events (white) · Fotoğraflarla MÜMDER (navy-deep, photo mosaic) · Neler Sunuyoruz (white) · Başkan'dan Mesaj
    (sky) · Değerli Mezunlarımız (navy) · İş Birliği Kurumlarımız (white) · membership band (photo under navy) · kamu yararı (sand) · footer.
    After the hero every band is a "sheet": rounded top corners, 2 rem over the band before it. The page has one h1, hidden from the
    eye (the slider headlines are h2). The welcome sentence is draft wording that waits for the association's approval.
--}}
@php
    use Illuminate\Support\Carbon;

    $on = fn (string $key): bool => $sections[$key] ?? false;

    $hasSlider = $on('slider') && $slides->isNotEmpty();

    $slideData = $slides->map(fn ($post): array => [
        'href' => $post->url(),
        'title' => $post->title,
        'date' => $post->published_at,
        'excerpt' => $post->excerptText(300),
        'imageSrc' => $post->coverUrl('1440'),
        'imagePoster' => $post->coverPoster(),
        'imageSrcset' => $post->coverSrcset(),
        'imageAlt' => (string) $post->cover_alt,
    ])->all();

    // The card beside the slider: the next event, else the latest past one.
    $spot = $events[0] ?? null;

    $statData = collect($stats)->map(fn (array $stat): array => [
        'label' => $stat['label'],
        'value' => $stat['value'].($stat['suffix'] ?? ''),
    ])->all();

    // Photographs: three round ones in the welcome sentence, then the mosaic (the rest when there are enough, else all). Known
    // landscape photographs (poster === false) come first and alone make the round ones; photographs of unknown shape (null) and
    // posters (true: portrait or square, text baked in) only fill in when there are too few, unknown ones before posters.
    $photos = collect($galleryPhotos);
    $landscape = $photos->filter(fn (array $photo): bool => ($photo['poster'] ?? null) === false)->values();
    $ordered = $landscape
        ->concat($photos->filter(fn (array $photo): bool => ($photo['poster'] ?? null) === null))
        ->concat($photos->filter(fn (array $photo): bool => ($photo['poster'] ?? null) === true))
        ->values();
    $pills = $landscape->take(3)->values();
    $mosaic = ($ordered->count() - $pills->count() >= 5 ? $ordered->slice($pills->count()) : $ordered)->take(7)->values();
    $bandPhoto = $landscape->get($pills->count() + $mosaic->count()) ?? $landscape->get(5) ?? $ordered->first();

    // Tile shapes of the mosaic by number of photographs: a 2-column grid on a phone, 4 columns from 768 px.
    $shapes = match (true) {
        $mosaic->count() >= 7 => ['col-span-2 row-span-2', '', 'row-span-2', '', 'col-span-2', '', ''],
        $mosaic->count() === 6 => ['col-span-2 row-span-2', '', 'row-span-2', '', 'col-span-2', 'col-span-2'],
        $mosaic->count() === 5 => ['col-span-2 row-span-2', '', '', '', ''],
        $mosaic->count() === 4 => ['col-span-2 row-span-2', '', '', 'col-span-2'],
        $mosaic->count() === 3 => ['col-span-2 row-span-2', 'md:col-span-2', 'md:col-span-2'],
        $mosaic->count() === 2 => ['row-span-2 md:col-span-2', 'row-span-2 md:col-span-2'],
        default => ['col-span-2 row-span-2 md:col-span-4'],
    };

    // Quick access tiles: ground, title, text, round arrow badge.
    $tiles = [
        ['bg-navy text-white', 'text-white', 'text-navy-line', 'bg-white/15 text-white group-hover:bg-gold group-hover:text-navy-deep'],
        ['bg-gold text-navy-deep', 'text-navy-deep', 'text-navy-deep', 'bg-navy-deep/10 text-navy-deep group-hover:bg-navy-deep group-hover:text-gold-light'],
        ['bg-sky text-navy', 'text-navy', 'text-ink-muted', 'bg-navy/10 text-navy group-hover:bg-navy group-hover:text-white'],
        ['bg-sand text-navy', 'text-navy', 'text-ink-muted', 'bg-gold/25 text-navy group-hover:bg-navy group-hover:text-white'],
    ];

    // News: the first three beside the events (feature card and two cards), the rest as a plain list in the side column.
    $hasNews = $on('latest_news') && $latestPosts->isNotEmpty();
    $otherPosts = $hasNews ? $latestPosts->slice(3)->values() : collect();
    $hasEvents = $on('events') && $events !== [];
    $hasSide = $hasEvents || $otherPosts->isNotEmpty();
    $newsHeading = $hasNews ? 'son-haberler' : 'etkinlikler';

    $h2 = 'mt-4 font-serif text-3xl text-navy';
    $more = 'group inline-flex min-h-11 shrink-0 items-center gap-2 font-semibold text-navy transition-colors duration-200 hover:text-gold-deep';
    $moreDark = 'group inline-flex min-h-11 shrink-0 items-center gap-2 font-semibold text-gold-light transition-colors duration-200 hover:text-white';
    $pillClass = 'mx-1 inline-block h-12 w-20 rounded-full object-cover align-middle shadow-card ring-2 ring-white md:h-16 md:w-28 lg:h-18 lg:w-32';
@endphp
<x-layouts::site title="Ana Sayfa" full-title="MÜMDER | Marmara Üniversitesi Mezun ve Mensupları Derneği"
    description="Marmara Üniversitesi Mezun ve Mensupları Derneği" :structured-data="\App\Support\SiteMetadata::organization()">
    <h1 class="sr-only">Marmara Üniversitesi Mezun ve Mensupları Derneği</h1>

    {{-- ============================== Hero: the sliding news beside the latest event ============================== --}}
    <div class="-mt-(--header-block) bg-sky pt-(--header-block) pb-16 md:pb-20">
        @if ($hasSlider || ($hasEvents && $spot))
            <x-container class="pt-4 md:pt-5">
                <div class="grid gap-4 md:gap-6 lg:grid-cols-12">
                    @if ($hasSlider)
                        <div data-section="slider" @class(['min-w-0', 'lg:col-span-8' => $hasEvents && $spot, 'lg:col-span-12' => ! ($hasEvents && $spot)])>
                            <x-slider :slides="$slideData" label="Öne çıkan haberler" />
                        </div>
                    @endif

                    @if ($hasEvents && $spot)
                        <div data-section="events" @class(['min-w-0', 'lg:col-span-4' => $hasSlider, 'lg:col-span-12' => ! $hasSlider])>
                            <x-card
                                variant="spot"
                                href="/faaliyetler/etkinlikler"
                                :label="$spot['upcoming'] ? 'Yaklaşan etkinlik' : 'Son etkinlik'"
                                :title="$spot['title']"
                                :date="$spot['startsAt']"
                                :meta="$spot['location']"
                                cta="Tüm etkinlikler"
                                :image-src="$spot['imageUrl']"
                                :image-srcset="$spot['imageSrcset']"
                                :image-alt="$spot['imageAlt']"
                                :poster="$spot['imagePoster'] ?? null"
                                :eager="! $hasSlider"
                                :level="2"
                            />
                        </div>
                    @endif
                </div>
            </x-container>
        @endif
    </div>

    {{-- ============================== Karşılama cümlesi ve hızlı erişim ============================== --}}
    @if ($on('welcome'))
        <div data-section="welcome">
            <x-section tone="paper" :sheet="true" labelledby="karsilama-baslik">
                <x-container>
                    <span aria-hidden="true" class="title-bar"></span>
                    <h2 id="karsilama-baslik" class="sr-only">Karşılama</h2>
                    <p class="mt-6 max-w-6xl font-serif text-statement font-normal text-navy">
                        Marmara’nın mezunlarını
                        @if ($pills->has(0))<x-image :src="$pills[0]['url']" :srcset="$pills[0]['srcset']" sizes="8rem" alt="" class="{{ $pillClass }}" />@endif
                        buluşturuyor, öğrencilerine
                        @if ($pills->has(1))<x-image :src="$pills[1]['url']" :srcset="$pills[1]['srcset']" sizes="8rem" alt="" class="{{ $pillClass }}" />@endif
                        burs veriyor, üniversitemize
                        @if ($pills->has(2))<x-image :src="$pills[2]['url']" :srcset="$pills[2]['srcset']" sizes="8rem" alt="" class="{{ $pillClass }}" />@endif
                        değer katıyoruz.
                    </p>

                    @if ($quickLinks !== [])
                        <nav aria-label="Hızlı erişim" class="mt-12 md:mt-16">
                            <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4 xl:gap-5">
                                @foreach ($quickLinks as $link)
                                    @php [$ground, $titleTone, $textTone, $badge] = $tiles[$loop->index % 4]; @endphp
                                    <li class="flex">
                                        <a href="{{ $link['url'] }}" class="group flex min-h-44 w-full flex-col rounded-lg p-7 shadow-card ring-1 ring-line-cool/60 lift {{ $ground }}">
                                            <span class="font-serif text-xl font-semibold {{ $titleTone }}">{{ $link['title'] }}</span>
                                            <span class="mt-3 text-base {{ $textTone }}">{{ $link['description'] }}</span>
                                            <span aria-hidden="true" class="mt-auto flex size-11 items-center justify-center self-end rounded-full transition-colors duration-200 {{ $badge }}">
                                                <x-icon name="arrow-right" class="nudge size-5" />
                                            </span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </nav>
                    @endif
                </x-container>
            </x-section>
        </div>
    @endif

    {{-- ============================== Sayılarla MÜMDER ============================== --}}
    @if ($on('stats') && $stats !== [])
        <div data-section="stats">
            <x-stat-band :sheet="true" title="Sayılarla MÜMDER" :stats="$statData" />
        </div>
    @endif

    {{-- ============================== Son Haberler beside Etkinlikler ============================== --}}
    @if ($hasNews || $hasSide)
        <x-section tone="white" :sheet="true" :labelledby="$newsHeading">
            <x-container>
                <div class="grid gap-x-12 gap-y-16 lg:grid-cols-12">
                    @if ($hasNews)
                        <div data-section="latest_news" @class(['min-w-0', 'lg:col-span-8' => $hasSide, 'lg:col-span-12' => ! $hasSide])>
                            <div class="mb-8 flex flex-wrap items-end justify-between gap-x-4 gap-y-2 md:mb-10">
                                <div>
                                    <span aria-hidden="true" class="title-bar"></span>
                                    <h2 id="son-haberler" class="{{ $h2 }}">Son Haberler</h2>
                                </div>
                                <a href="/medya/haberler" class="{{ $more }}">
                                    <span class="link-grow">Tüm haberler</span>
                                    <x-icon name="arrow-right" class="nudge size-5" />
                                </a>
                            </div>

                            <x-news-layout :posts="$latestPosts" :limit="$hasSide ? 3 : 5" :columns="$hasSide ? 2 : 3" :eager="! $hasSlider && ! ($hasEvents && $spot)" />
                        </div>
                    @endif

                    @if ($hasSide)
                        <div @class(['min-w-0', 'lg:col-span-4' => $hasNews, 'lg:col-span-12' => ! $hasNews])>
                            @if ($hasEvents)
                                <div class="mb-8 md:mb-10">
                                    <span aria-hidden="true" class="title-bar"></span>
                                    <h2 id="etkinlikler" class="{{ $h2 }}">Etkinlikler</h2>
                                </div>

                                <div class="rounded-xl bg-sky p-6 md:p-8">
                                    <ul class="divide-y divide-navy/15">
                                        @foreach ($events as $event)
                                            @php $start = Carbon::instance($event['startsAt'])->timezone('Europe/Istanbul'); @endphp
                                            <li class="flex gap-5 py-6 first:pt-0 last:pb-0">
                                                <time datetime="{{ $start->toDateString() }}" class="flex size-24 shrink-0 flex-col items-center justify-center rounded-lg bg-navy text-center text-white shadow-card">
                                                    <span class="font-serif text-day font-semibold">{{ $start->format('j') }}</span>
                                                    <span class="mt-1 text-sm font-semibold text-gold-light">{{ $start->translatedFormat('F') }}</span>
                                                </time>
                                                <div class="min-w-0">
                                                    @unless ($event['upcoming'])
                                                        <p class="text-sm font-semibold text-gold-deep">Geçmiş etkinlik · {{ $start->format('Y') }}</p>
                                                    @endunless
                                                    <h3 class="font-serif text-xl font-semibold break-words text-navy">{{ $event['title'] }}</h3>
                                                    @if (filled($event['location']))
                                                        <p class="mt-1 text-base text-ink-muted">{{ $event['location'] }}</p>
                                                    @endif
                                                </div>
                                            </li>
                                        @endforeach
                                    </ul>

                                    <a href="/faaliyetler/etkinlikler" class="{{ $more }} mt-6">
                                        <span class="link-grow">Tüm etkinlikler</span>
                                        <x-icon name="arrow-right" class="nudge size-5" />
                                    </a>
                                </div>
                            @endif

                            @if ($otherPosts->isNotEmpty())
                                <h2 @class(['font-serif text-xl font-semibold text-navy', 'mt-12' => $hasEvents])>Diğer haberler</h2>
                                <ul class="mt-3 divide-y divide-line-cool border-t-2 border-navy">
                                    @foreach ($otherPosts as $post)
                                        @php $day = $post->published_at?->timezone('Europe/Istanbul'); @endphp
                                        <li class="row group relative py-4">
                                            @if ($day)
                                                <p><time datetime="{{ $day->toDateString() }}" class="text-sm font-semibold text-gold-deep">{{ $day->translatedFormat('j F Y') }}</time></p>
                                            @endif
                                            <p class="font-serif text-lg font-semibold text-navy">
                                                <a href="{{ $post->url() }}" class="stretch group-hover:text-gold-deep">{{ $post->title }}</a>
                                            </p>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endif
                </div>
            </x-container>
        </x-section>
    @endif

    {{-- ============================== Fotoğraflarla MÜMDER: the photo mosaic on navy-deep ============================== --}}
    @if ($on('gallery') && $mosaic->isNotEmpty())
        <div data-section="gallery">
            <section aria-labelledby="galeri" data-surface="dark" class="sheet bg-navy-deep py-16 text-white md:py-24">
                <x-container>
                    <div class="mb-8 flex flex-wrap items-end justify-between gap-x-4 gap-y-2 md:mb-12">
                        <div>
                            <span aria-hidden="true" class="title-bar"></span>
                            <h2 id="galeri" class="mt-4 font-serif text-3xl text-white">Fotoğraflarla MÜMDER</h2>
                        </div>
                        <a href="/medya/galeri" class="{{ $moreDark }}">
                            <span class="link-grow">Galeriye git</span>
                            <x-icon name="arrow-right" class="nudge size-5" />
                        </a>
                    </div>

                    <ul class="rows-bento grid grid-flow-dense grid-cols-2 gap-3 md:grid-cols-4 md:gap-4">
                        @foreach ($mosaic as $photo)
                            <li class="{{ $shapes[$loop->index] ?? '' }} group relative min-h-0 overflow-hidden rounded-lg bg-navy-dark shadow-card">
                                <x-image
                                    :src="$photo['url']"
                                    :srcset="$photo['srcset']"
                                    :sizes="$loop->first ? '(min-width: 48rem) 38rem, 100vw' : '(min-width: 48rem) 19rem, 50vw'"
                                    :alt="$photo['alt']"
                                    :redundant-with="$photo['galleryTitle']"
                                    class="zoom size-full object-cover object-center"
                                />
                                <div class="shade-caption absolute inset-x-0 bottom-0 px-4 pt-10 pb-3"><p class="line-clamp-2 text-sm font-semibold text-white">{{ $photo['galleryTitle'] }}</p></div>
                            </li>
                        @endforeach
                    </ul>
                </x-container>
            </section>
        </div>
    @endif

    {{-- ============================== Neler Sunuyoruz ============================== --}}
    @if ($on('services') && $services !== [])
        <div data-section="services">
            <x-section tone="white" :sheet="true" labelledby="neler-sunuyoruz-baslik">
                <x-container>
                    <div class="mb-8 md:mb-12">
                        <span aria-hidden="true" class="title-bar"></span>
                        <h2 id="neler-sunuyoruz-baslik" class="{{ $h2 }}">Neler Sunuyoruz</h2>
                    </div>
                    <x-services-grid :services="$services" />
                </x-container>
            </x-section>
        </div>
    @endif

    {{-- ============================== Başkan'dan Mesaj ============================== --}}
    @if ($on('president') && $president !== null)
        <div data-section="president">
            <x-section tone="sky" :sheet="true" labelledby="baskandan-mesaj-baslik">
                <x-container>
                    <x-quote
                        variant="portrait"
                        id="baskandan-mesaj-baslik"
                        title="Başkan'dan Mesaj"
                        :text="$president['quote']"
                        :name="$president['name']"
                        :role="$president['title']"
                        :photo-src="$president['photoUrl']"
                        :photo-alt="$president['name'].', '.$president['title']"
                        :href="$president['url']"
                    />
                </x-container>
            </x-section>
        </div>
    @endif

    {{-- ============================== Değerli Mezunlarımız ============================== --}}
    @if ($on('alumni') && $alumni !== [])
        <div data-section="alumni">
            <x-section tone="navy" :sheet="true" labelledby="mezunlar-baslik">
                <x-container>
                    <div class="mb-10 flex flex-wrap items-end justify-between gap-x-4 gap-y-2 md:mb-14">
                        <div>
                            <span aria-hidden="true" class="title-bar"></span>
                            <h2 id="mezunlar-baslik" class="mt-4 font-serif text-3xl text-white">Değerli Mezunlarımız</h2>
                        </div>
                        <a href="/mezunlar/degerli-mezunlarimiz" class="{{ $moreDark }}">
                            <span class="link-grow">Tüm mezunlar</span>
                            <x-icon name="arrow-right" class="nudge size-5" />
                        </a>
                    </div>

                    <ul class="grid grid-cols-2 gap-x-4 gap-y-10 md:grid-cols-3 lg:grid-cols-6 lg:gap-x-6">
                        @foreach ($alumni as $person)
                            <li class="min-w-0">
                                <x-person-card
                                    shape="round"
                                    :name="$person['name']"
                                    :role="$person['title']"
                                    :photo-src="$person['photoUrl']"
                                    :photo-srcset="$person['photoSrcset']"
                                    :photo-alt="$person['photoAlt']"
                                />
                            </li>
                        @endforeach
                    </ul>
                </x-container>
            </x-section>
        </div>
    @endif

    {{-- ============================== İş Birliği Kurumlarımız ============================== --}}
    @if ($on('partners') && $partners !== [])
        <div data-section="partners">
            <x-section tone="white" :sheet="true" labelledby="is-birligi-baslik">
                <x-container>
                    <div class="mb-8 md:mb-12">
                        <span aria-hidden="true" class="title-bar"></span>
                        <h2 id="is-birligi-baslik" class="{{ $h2 }}">İş Birliği Kurumlarımız</h2>
                    </div>

                    <ul class="grid grid-cols-3 gap-3 md:grid-cols-4 md:gap-4 lg:grid-cols-6">
                        @foreach ($partners as $partner)
                            @php $partnerTag = filled($partner['url']) ? 'a' : 'div'; @endphp
                            <li class="flex min-w-0">
                                <{{ $partnerTag }} @if (filled($partner['url'])) href="{{ $partner['url'] }}" rel="noopener" @endif class="group flex h-28 w-full items-center justify-center rounded-lg bg-white p-4 shadow-card ring-1 ring-line-cool lift md:h-32 md:p-5">
                                    @if (filled($partner['logoUrl']))
                                        <img src="{{ $partner['logoUrl'] }}" alt="{{ $partner['logoAlt'] }}" loading="lazy" decoding="async" class="max-h-full max-w-full object-contain">
                                    @else
                                        <span class="min-w-0 text-center font-serif text-base font-semibold break-words text-navy md:text-lg">{{ $partner['name'] }}</span>
                                    @endif
                                </{{ $partnerTag }}>
                            </li>
                        @endforeach
                    </ul>
                </x-container>
            </x-section>
        </div>
    @endif

    {{-- ============================== Üyelik bandı ============================== --}}
    @if ($on('membership_band'))
        <div data-section="membership_band">
            <x-band
                tone="navy-dark"
                :sheet="true"
                id="uyelik-baslik"
                title="Aramıza katılın"
                text="MÜMDER'e üye olun, mezunlar topluluğunun bir parçası olun."
                :image-src="$bandPhoto['url'] ?? null"
                :image-srcset="$bandPhoto['srcset'] ?? null"
                class="md:py-28!"
            >
                <x-slot:actions>
                    <x-button variant="gold" size="lg" href="/uye-ol">Üye Ol</x-button>
                    <x-button variant="ghost" size="lg" href="/destek-ol">Destek Ol</x-button>
                </x-slot:actions>
            </x-band>
        </div>
    @endif

    {{-- ============================== Kamu yararı şeridi ============================== --}}
    @if ($on('public_benefit') && filled($publicBenefitText))
        <div data-section="public_benefit">
            <x-band tone="sand" :sheet="true" :inline="true" title="Kamu yararına çalışan dernek" :text="$publicBenefitText" />
        </div>
    @endif
</x-layouts::site>
