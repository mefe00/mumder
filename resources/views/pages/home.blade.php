{{--
    Home page (backend contract, front end by the live design of 2026-11-30).

    $slides             Collection<int, Post>   slider posts (empty when the slider is off)
    $latestPosts        Collection<int, Post>   latest posts, without the slider ones
    $stats              array<int, array{label, value, suffix}>
    $services           array<int, array{title, description, link}>
    $president          ?array{name, title, quote, photoUrl, url}
    $publicBenefitText  ?string
    $sections           array<string, bool>     visibility switches (HomepageSettings::SECTIONS)

    A section is printed only when it is switched on and has data; each carries data-section="<key>".

    Rhythm (SPEC §4 order, one tone or one photograph after the other): slider (full-bleed photograph) · Sayılarla MÜMDER
    (navy-dark) · Son Haberler (surface-muted, photographs) · Neler Sunuyoruz (white) · Başkan'dan Mesaj (navy-tint) ·
    kamu yararı (white, hairlines) · üyelik bandı (navy-dark, so the navy footer below stays a block of its own) · footer.
    The page has one h1, hidden from the eye (the slider headlines are h2).
--}}
@php
    $hasSlider = ($sections['slider'] ?? false) && $slides->isNotEmpty();

    $slideData = $slides->map(fn ($post): array => [
        'href' => $post->url(),
        'title' => $post->title,
        'date' => $post->published_at,
        'excerpt' => $post->excerptText(),
        'imageSrc' => $post->coverUrl('1440'),
        'imageSrcset' => $post->coverSrcset(),
        'imageAlt' => (string) $post->cover_alt,
    ])->all();

    $statData = collect($stats)->map(fn (array $stat): array => [
        'label' => $stat['label'],
        'value' => $stat['value'].($stat['suffix'] ?? ''),
    ])->all();

    $heading = 'font-serif text-3xl tracking-tight text-navy';
@endphp
<x-layouts::site title="Ana Sayfa" full-title="MÜMDER | Marmara Üniversitesi Mezun ve Mensupları Derneği" description="Marmara Üniversitesi Mezun ve Mensupları Derneği">
    <h1 class="sr-only">Marmara Üniversitesi Mezun ve Mensupları Derneği</h1>

    @if ($hasSlider)
        <div data-section="slider">
            <x-slider :slides="$slideData" label="Öne çıkan haberler" />
        </div>
    @endif

    @if (($sections['stats'] ?? false) && $stats !== [])
        <div data-section="stats">
            <x-stat-band title="Sayılarla MÜMDER" :stats="$statData" />
        </div>
    @endif

    @if (($sections['latest_news'] ?? false) && $latestPosts->isNotEmpty())
        <div data-section="latest_news">
            <x-section tone="muted" labelledby="son-haberler-baslik">
                <x-container>
                    <div class="mb-10 flex flex-col gap-6 md:mb-12 md:flex-row md:items-end md:justify-between">
                        <h2 id="son-haberler-baslik" class="{{ $heading }}">Son Haberler</h2>
                        <x-button variant="outline" href="/medya/haberler" class="self-start md:self-auto">
                            Tüm haberler
                            <x-icon name="arrow-right" class="size-5" />
                        </x-button>
                    </div>

                    <x-news-layout :posts="$latestPosts" :eager="! $hasSlider" />
                </x-container>
            </x-section>
        </div>
    @endif

    @if (($sections['services'] ?? false) && $services !== [])
        <div data-section="services">
            <x-section tone="white" labelledby="neler-sunuyoruz-baslik">
                <x-container>
                    <h2 id="neler-sunuyoruz-baslik" class="{{ $heading }}">Neler Sunuyoruz</h2>
                    <x-services-grid :services="$services" class="mt-10 md:mt-12" />
                </x-container>
            </x-section>
        </div>
    @endif

    @if (($sections['president'] ?? false) && $president !== null)
        <div data-section="president">
            <x-section tone="tint" labelledby="baskandan-mesaj-baslik">
                <x-container>
                    <h2 id="baskandan-mesaj-baslik" class="{{ $heading }}">Başkan'dan Mesaj</h2>
                    <x-quote
                        class="mt-10 md:mt-12"
                        :text="$president['quote']"
                        :name="$president['name']"
                        :role="$president['title']"
                        :photo-src="$president['photoUrl']"
                        :href="$president['url']"
                    />
                </x-container>
            </x-section>
        </div>
    @endif

    @if (($sections['public_benefit'] ?? false) && filled($publicBenefitText))
        <div data-section="public_benefit">
            <x-band tone="white" title="Kamu yararına çalışan dernek" :text="$publicBenefitText" />
        </div>
    @endif

    @if ($sections['membership_band'] ?? false)
        <div data-section="membership_band">
            <x-band tone="navy-dark" title="Aramıza katılın" text="MÜMDER'e üye olun, mezunlar topluluğunun bir parçası olun.">
                <x-slot:actions>
                    <x-button variant="light" size="lg" href="/uye-ol">Üye Ol</x-button>
                </x-slot:actions>
            </x-band>
        </div>
    @endif
</x-layouts::site>
