{{--
    Component showcase (/_onizleme/bilesenler, local only): the tokens and the components of the design system.
    The block "Örnek ana sayfa" goes between the introduction and the catalogue; the catalogue sections
    below are token documentation. Hex values shown here are checked against resources/css/app.css by
    tests/Feature/Design/ShowcaseTest.php.
--}}
@php
    $colorGroups = [
        'Kurum rengi ve tonları' => [
            ['navy', '#003366', 'bg-navy', 'Başlıklar, bağlantılar, dolu düğmeler ve footer zemini. Beyazda 12.6:1.'],
            ['navy-dark', '#002952', 'bg-navy-dark', 'Üzerine gelince ve Sayılarla MÜMDER zemini. Beyaz metin 14.6:1.'],
            ['navy-soft', '#4D7099', 'bg-navy-soft', 'Tarih metni, ince vurgu çizgileri ve ayırıcılar. Beyazda 5.1:1.'],
            ['navy-tint', '#EEF3F8', 'bg-navy-tint', 'Kayan alan paneli, üyelik bandı ve menü tanıtım kutusu.'],
        ],
        'Nötrler' => [
            ['white', '#FFFFFF', 'bg-white', 'Sayfa zemini; koyu zeminlerde metin.'],
            ['surface-muted', '#F5F7FA', 'bg-surface-muted', 'Dönüşümlü bölüm zemini.'],
            ['line', '#E4E7EB', 'bg-line', 'İnce ayırıcı çizgiler ve kenarlıklar.'],
            ['ink-muted', '#52606D', 'bg-ink-muted', 'İkincil metin. Beyazda 6.5:1, açık gri zeminde 6.0:1.'],
            ['ink', '#1F2933', 'bg-ink', 'Gövde metni. Beyazda 14.8:1.'],
        ],
        'Durum renkleri (yalnız formlarda)' => [
            ['danger', '#B42318', 'bg-danger', 'Hata iletileri ve geçersiz alan çerçevesi. Beyazda 6.6:1.'],
            ['success', '#1E6B3A', 'bg-success', 'Başarı iletileri. Beyazda 6.5:1.'],
        ],
    ];

    // Step, class, size, mobile size, line height.
    $typeScale = [
        ['sm', 'text-sm', '14 px', null, '1.6'],
        ['base', 'text-base', '16 px', null, '1.6'],
        ['lg', 'text-lg', '18 px', null, '1.6'],
        ['xl', 'text-xl', '24 px', null, '1.2'],
        ['2xl', 'text-2xl', '32 px', '28 px', '1.2'],
        ['3xl', 'text-3xl', '40 px', '32 px', '1.2'],
        ['4xl', 'text-4xl', '56 px', '40 px', '1.05, harf aralığı -0.01em'],
    ];

    $spacing = [
        ['1', '4 px', 'w-1'], ['2', '8 px', 'w-2'], ['3', '12 px', 'w-3'], ['4', '16 px', 'w-4'],
        ['6', '24 px', 'w-6'], ['8', '32 px', 'w-8'], ['12', '48 px', 'w-12'], ['16', '64 px', 'w-16'],
    ];

    $iconGroups = [
        'Gezinme ve denetim' => ['menu', 'close', 'chevron-down', 'chevron-right', 'arrow-left', 'arrow-right', 'external'],
        'Oynatma' => ['pause', 'play'],
        'Sosyal medya' => ['instagram', 'facebook', 'linkedin', 'x', 'youtube', 'nsosyal'],
    ];
@endphp

<x-layouts::site title="Bileşen vitrini" description="MÜMDER tasarım sistemi: renkler, yazı ölçeği, boşluklar ve ikonlar." :noindex="true">
    <x-section>
        <x-container>
            <p class="text-sm font-semibold text-navy-soft">Tasarım sistemi</p>
            <h1 class="mt-2 max-w-3xl text-3xl tracking-tight text-navy">MÜMDER bileşen vitrini</h1>
            <p class="mt-4 max-w-2xl text-lg text-ink-muted">Marmara Üniversitesi Mezunları Derneği'nin internet sitesinde kullanılan renkler, yazı ölçeği, boşluklar ve ikonlar. Site bu değerlerin dışına çıkmaz.</p>

            <nav aria-label="Bu sayfadaki bölümler" class="mt-8">
                <ul class="flex flex-wrap gap-x-6 gap-y-2">
                    @foreach (['renkler' => 'Renkler', 'yazi-olcegi' => 'Yazı ölçeği', 'bosluk' => 'Boşluk ölçeği', 'yuzey' => 'Köşe ve gölge', 'ikonlar' => 'İkonlar'] as $anchor => $label)
                        <li>
                            <a href="#{{ $anchor }}" class="inline-flex min-h-11 items-center font-medium text-navy underline underline-offset-4 transition-colors hover:text-navy-dark">{{ $label }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        </x-container>
    </x-section>

    {{-- Örnek ana sayfa: the composed home page goes here once its components exist. --}}

    <x-section tone="muted" id="renkler" labelledby="renkler-baslik">
        <x-container>
            <h2 id="renkler-baslik" class="text-3xl tracking-tight text-navy">Renkler</h2>
            <p class="mt-3 max-w-2xl text-lg text-ink-muted">Tek kurum rengi lacivert ve ondan türetilmiş üç ton. Gerisi nötrdür.</p>

            @foreach ($colorGroups as $group => $colors)
                <h3 class="mt-10 text-xl text-navy">{{ $group }}</h3>
                <ul @class([
                    'mt-4 grid gap-4 sm:grid-cols-2',
                    'lg:grid-cols-4' => count($colors) === 4,
                    'lg:grid-cols-5' => count($colors) === 5,
                    'lg:grid-cols-3' => count($colors) < 4,
                ])>
                    @foreach ($colors as [$name, $hex, $swatch, $use])
                        <li class="overflow-hidden rounded-md border border-line bg-white">
                            <div class="h-20 border-b border-line {{ $swatch }}"></div>
                            <div class="p-4">
                                <p class="font-semibold text-ink">{{ $name }}</p>
                                <p class="text-sm text-ink-muted tabular-nums">{{ $hex }}</p>
                                <p class="mt-2 text-sm">{{ $use }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </x-container>
    </x-section>

    <x-section id="yazi-olcegi" labelledby="yazi-olcegi-baslik">
        <x-container>
            <h2 id="yazi-olcegi-baslik" class="text-3xl tracking-tight text-navy">Yazı ölçeği</h2>
            <p class="mt-3 max-w-2xl text-lg text-ink-muted">Başlıklar Source Serif 4, metin Inter. En büyük üç kademe 768 pikselin altında küçülür.</p>

            <div class="mt-8 grid gap-6 md:grid-cols-2">
                <div class="rounded-md border border-line p-6">
                    <h3 class="text-xl text-navy">Source Serif 4</h3>
                    <p class="mt-1 text-sm text-ink-muted">Başlıklar · 400 ve 600</p>
                    <p class="mt-4 font-serif text-2xl font-semibold">Aa Bb Cc Çç Ğğ İı Öö Şş Üü</p>
                    <p class="mt-2 font-serif text-lg">Mezunlar bir arada, üniversite yanında.</p>
                </div>
                <div class="rounded-md border border-line p-6">
                    <h3 class="text-xl text-navy">Inter</h3>
                    <p class="mt-1 text-sm text-ink-muted">Metin · 400, 500 ve 600</p>
                    <p class="mt-4 text-2xl font-semibold">Aa Bb Cc Çç Ğğ İı Öö Şş Üü</p>
                    <p class="mt-2 text-lg">Üye Ol · Destek Ol · Mezunlar Derneği</p>
                </div>
            </div>

            <div class="mt-10 border-b border-line">
                @foreach ($typeScale as [$step, $class, $size, $mobile, $leading])
                    <div class="border-t border-line py-6">
                        <p class="text-sm text-ink-muted">
                            <span class="font-semibold text-ink">{{ $step }}</span>
                            · {{ $size }}@if ($mobile), 768 pikselin altında {{ $mobile }}@endif
                            · satır yüksekliği {{ $leading }}
                        </p>
                        <div class="mt-3 grid gap-4 md:grid-cols-2">
                            <p class="font-serif font-semibold break-words text-navy {{ $class }}">Marmara Mezunları</p>
                            <p class="break-words {{ $class }}">{{ in_array($step, ['sm', 'base', 'lg'], true) ? 'Mezunlarımızı, öğrencilerimizi ve üniversitemizi bir araya getiriyoruz.' : 'Üye Ol, Destek Ol' }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-container>
    </x-section>

    <x-section tone="muted" id="bosluk" labelledby="bosluk-baslik">
        <x-container>
            <h2 id="bosluk-baslik" class="text-3xl tracking-tight text-navy">Boşluk ölçeği</h2>
            <p class="mt-3 max-w-2xl text-lg text-ink-muted">Bütün aralıklar 4 pikselin katıdır. Bölümler arası dikey boşluk 48 piksel, 768 pikselden itibaren 64 pikseldir. İçerik en fazla 1200 piksel genişliktedir; kenarlarda mobilde 16, geniş ekranda 24 piksel pay kalır.</p>

            <ul class="mt-8 max-w-xl divide-y divide-line rounded-md border border-line bg-white">
                @foreach ($spacing as [$step, $size, $bar])
                    <li class="flex items-center gap-4 px-4 py-3">
                        <span class="w-8 shrink-0 text-sm font-semibold tabular-nums text-ink">{{ $step }}</span>
                        <span class="w-14 shrink-0 text-sm text-ink-muted tabular-nums">{{ $size }}</span>
                        <span class="h-3 rounded-sm bg-navy {{ $bar }}"></span>
                    </li>
                @endforeach
            </ul>
        </x-container>
    </x-section>

    <x-section id="yuzey" labelledby="yuzey-baslik">
        <x-container>
            <h2 id="yuzey-baslik" class="text-3xl tracking-tight text-navy">Köşe ve gölge</h2>
            <p class="mt-3 max-w-2xl text-lg text-ink-muted">Köşeler yumuşatılmıştır ama yuvarlak değildir. Gölge yalnız açılan menü panellerinde vardır; kartlarda ve bantlarda yoktur.</p>

            <ul class="mt-8 grid gap-4 sm:grid-cols-3">
                <li class="rounded-sm border border-line bg-surface-muted p-6">
                    <p class="font-semibold text-ink">sm · 4 px</p>
                    <p class="mt-1 text-sm text-ink-muted">Etiket, rozet ve küçük öğeler.</p>
                </li>
                <li class="rounded-md border border-line bg-surface-muted p-6">
                    <p class="font-semibold text-ink">md · 6 px</p>
                    <p class="mt-1 text-sm text-ink-muted">Kart, görsel, düğme ve form alanları.</p>
                </li>
                <li class="rounded-md border border-line bg-white p-6 shadow-sm">
                    <p class="font-semibold text-ink">Panel gölgesi</p>
                    <p class="mt-1 text-sm text-ink-muted">Yalnız açılır menü panelleri.</p>
                </li>
            </ul>
        </x-container>
    </x-section>

    <x-section tone="muted" id="ikonlar" labelledby="ikonlar-baslik">
        <x-container>
            <h2 id="ikonlar-baslik" class="text-3xl tracking-tight text-navy">İkonlar</h2>
            <p class="mt-3 max-w-2xl text-lg text-ink-muted">İkon yalnız işlevi olan yerde kullanılır: menü, ok, kapat, durdur ve oynat, sosyal medya. Süs için kullanılmaz. Bağlantının ya da düğmenin adı ikonun yanında ya da üzerinde yazılıdır.</p>

            @foreach ($iconGroups as $group => $names)
                <h3 class="mt-10 text-xl text-navy">{{ $group }}</h3>
                <ul class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-4 lg:grid-cols-7">
                    @foreach ($names as $name)
                        <li class="flex flex-col items-center rounded-md border border-line bg-white px-3 py-6 text-center">
                            <x-icon :name="$name" class="size-6 text-navy" />
                            <p class="mt-3 text-sm text-ink">{{ $name }}</p>
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </x-container>
    </x-section>
</x-layouts::site>
