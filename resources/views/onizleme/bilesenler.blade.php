{{--
    Component showcase (/_onizleme/bilesenler, local only): the tokens and the components of the design system.
    "Örnek ana sayfa" composes real content (slider and latest news); the catalogue below documents the tokens and
    every component. Hex values shown here are checked against resources/css/app.css by tests/Feature/Design/ShowcaseTest.php.
    Picture URLs come from the model methods only (coverUrl(), coverSrcset(), photoUrl()).
--}}
@php
    $colorGroups = [
        'Kurum rengi ve tonları' => [
            ['navy', '#003366', 'bg-navy', 'Başlıklar, bağlantılar, dolu düğmeler. Beyazda 12.6:1.'],
            ['navy-dark', '#00264D', 'bg-navy-dark', 'Üzerine gelince, koyu bölümler ve Sayılarla MÜMDER zemini.'],
            ['navy-deep', '#001A33', 'bg-navy-deep', 'Footer ve fotoğraf bandı zemini; altın dolgu üzerindeki metin.'],
            ['navy-mid', '#2E5C8A', 'bg-navy-mid', 'İnce vurgu çizgileri ve ayırıcılar.'],
            ['navy-line', '#C8D5E3', 'bg-navy-line', 'Lacivert zeminde ikincil metin.'],
        ],
        'Altın vurgu' => [
            ['gold', '#C49A3A', 'bg-gold', 'Dolgu ve çizgi: kısa başlık çizgisi, Destek Ol düğmesi.'],
            ['gold-deep', '#86631F', 'bg-gold-deep', 'Açık zeminde altın metin. Gökyüzü ve kumda 4.8:1.'],
            ['gold-light', '#E3C06B', 'bg-gold-light', 'Koyu zeminde altın metin. Lacivertte 7.2:1.'],
        ],
        'Açık zeminler ve nötrler' => [
            ['white', '#FFFFFF', 'bg-white', 'Kart ve bölüm zemini; koyu zeminlerde metin.'],
            ['paper', '#FBFAF7', 'bg-paper', 'Sayfa zemini.'],
            ['sky', '#E6F0F9', 'bg-sky', 'Gökyüzü: iç sayfa başlığı, menü tanıtımı, hafif bölüm zemini.'],
            ['sand', '#F6F0E4', 'bg-sand', 'Kum: sıcak bölüm zemini.'],
            ['line', '#E3DCCB', 'bg-line', 'İnce ayırıcı çizgiler ve kenarlıklar.'],
            ['line-cool', '#D5E1EE', 'bg-line-cool', 'Kart halkaları ve soğuk ayırıcılar.'],
            ['ink-muted', '#44505E', 'bg-ink-muted', 'İkincil metin. Kâğıtta 7:1.'],
            ['ink', '#14202B', 'bg-ink', 'Gövde metni. Kâğıtta 15:1.'],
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

    $slideOf = fn ($post, bool $cover = true) => [
        'href' => $post->url(),
        'title' => $post->title,
        'date' => $post->published_at,
        'excerpt' => $post->excerptText(),
        'imageSrc' => $cover ? $post->coverUrl('1440') : null,
        'imageSrcset' => $cover ? $post->coverSrcset() : null,
        'imageAlt' => $cover ? (string) $post->cover_alt : null,
    ];

    $sliderPosts = $content->sliderPosts();
    $slides = $sliderPosts->map(fn ($post) => $slideOf($post))->all();
    $sample = $content->latestPosts(4);

    // Catalogue examples: real news with real photographs. The cover of some posts is a logo or a poster, which crops
    // badly, so the picture examples take the posts below (by id) and fall back to any post with a cover. The
    // typographic examples are real posts too; their picture is left out on purpose.
    $pool = $content->latestPosts(40);
    $photoIds = [1, 2, 5, 6, 7, 9, 10, 12];
    $withCover = $pool->filter(fn ($post) => filled($post->coverUrl('960')))->values();
    $photos = $withCover->filter(fn ($post) => in_array($post->id, $photoIds, true))->values();
    $photos = $photos->count() >= 8 ? $photos : $withCover;
    $longPost = $photos->sortByDesc(fn ($post) => mb_strlen($post->title))->first();
    $photos = $photos->reject(fn ($post) => $post->is($longPost))->values();
    $texts = $pool->reject(fn ($post) => $photos->contains($post) || $post->is($longPost))->values();
    $texts = ($texts->isEmpty() ? $pool : $texts)->sortByDesc(fn ($post) => mb_strlen($post->excerptText()))->values();
    // The n-th item of a list, starting again from the first when the list is shorter.
    $nth = fn ($list, int $n) => $list->isEmpty() ? null : $list->values()[$n % $list->count()];
    $photoA = $nth($photos, 0);
    $photoD = $nth($photos, 1);
    $photoF = $nth($photos, 2);
    $newsThree = collect([$nth($photos, 3), $nth($photos, 4), $nth($photos, 5)])->filter()->unique('id')->values();
    $newsOne = collect([$nth($photos, 6)])->filter();
    $textB = $nth($texts, 0);
    $textE = $nth($texts, 1);
    $textG = $nth($texts, 2);
    $showCards = $photoA && $longPost && $textB;

    // Board members for the person grid: the chair has a wide card of their own on the board page, so the grid shows
    // the other members: the first eight with a photo and the first two without one.
    $members = $content->boardMembers()->reject(fn ($member) => $member->is_chair);
    $hasPhoto = fn ($member) => filled($member->person->photoUrl('480'));
    $people = $members->filter($hasPhoto)->take(8)->concat($members->reject($hasPhoto)->take(2))->values();

    // Home page sections whose content is not in the database yet (Sayılarla MÜMDER, Neler Sunuyoruz, the president's message)
    // come from the preview content as marked placeholders; filled records replace them without a change here.
    $stats = collect($content->stats())->map(fn ($stat) => ['value' => $stat['value'].$stat['suffix'], 'label' => $stat['label']])->all();
    $services = $content->services();
    $president = $content->president();
    $placeholderNote = fn (bool $dark = false) => '<p class="mb-6 inline-block rounded-sm border border-current px-2 text-sm font-medium '.($dark ? 'text-navy-line' : 'text-ink-muted').'">Yer tutucu</p>';

    // Form examples: the topics are generic, nothing is sent anywhere.
    $topics = ['uyelik' => 'Üyelik', 'burs' => 'Burs', 'etkinlik' => 'Etkinlikler', 'diger' => 'Diğer'];
    $contactWays = ['eposta' => 'E-posta ile', 'telefon' => 'Telefonla'];

    // A body as the panel editor writes it (the same HTML goes through RichText::clean() when it is printed).
    $sampleBody = <<<'HTML'
        <h2>Haberler ve sayfalar nasıl görünür</h2>
        <p>Yönetim panelindeki editörle yazılan metin, sitede bu kutudaki gibi görünür. Başlıklar, listeler, alıntılar ve tablolar sitenin yazı ve renk kurallarına göre biçimlenir; metnin hizası ya da rengi ayrıca ayarlanmaz.</p>
        <h3>Vurgu ve bağlantılar</h3>
        <p>Bir söz <strong>kalın</strong>, <em>eğik</em> ya da <u>altı çizili</u> yazılabilir. Bağlantılar lacivert renktedir ve altı çizilidir; <a href="https://www.marmara.edu.tr">Marmara Üniversitesi</a> sitesine giden bir bağlantı böyle görünür.</p>
        <h3>Listeler</h3>
        <ul>
            <li>Sırasız listeler, birbirinden bağımsız maddeler için kullanılır.</li>
            <li>Her madde kendi satırında başlar ve satır sonunda alt satıra devam edebilir; böylece uzun bir madde bile okunaklı kalır.</li>
            <li>İç içe liste de yazılabilir:
                <ul>
                    <li>ikinci düzey bir madde</li>
                    <li>bir madde daha</li>
                </ul>
            </li>
        </ul>
        <ol>
            <li>Sıralı listeler adım adım anlatılan işler içindir.</li>
            <li>Numaralar kendiliğinden verilir.</li>
            <li>Sıra değişirse numaralar da değişir.</li>
        </ol>
        <blockquote>
            <p>Alıntılar solda ince bir çizgiyle ve serif harflerle ayrılır; metinden kolayca seçilir.</p>
        </blockquote>
        <h3>Tablo</h3>
        <p>Tablolar çizgilerle ayrılır. Ekran dar olduğunda sayfa taşmaz; tablo kendi içinde yatay kaydırılır.</p>
        <table>
            <thead>
                <tr><th>Öğe</th><th>Nerede kullanılır</th><th>Not</th></tr>
            </thead>
            <tbody>
                <tr><td>Başlık</td><td>Metni bölümlere ayırmak için</td><td>İkinci düzeyden başlar; sayfanın birinci düzey başlığı ayrıca basılır.</td></tr>
                <tr><td>Liste</td><td>Sıralı ya da sırasız maddeler için</td><td>İç içe en fazla iki düzey önerilir.</td></tr>
                <tr><td>Tablo</td><td>Takvim ve karşılaştırmalar için</td><td>İlk satır başlık satırıdır.</td></tr>
            </tbody>
        </table>
        <hr>
        <p>Metnin geri kalanı, bu çizgiden sonra olduğu gibi devam eder.</p>
    HTML;

    $pageTrail = [
        ['label' => 'Hakkımızda', 'url' => '/hakkimizda'],
        ['label' => 'Yönetim', 'url' => '/hakkimizda/yonetim'],
        ['label' => 'Yönetim Kurulu', 'url' => null],
    ];
@endphp

<x-layouts::site title="Bileşen vitrini" description="MÜMDER tasarım sistemi: renkler, yazı ölçeği, boşluklar, ikonlar ve bileşenler." :noindex="true">
    {{-- The real header, built from the real menu; draft pages are included here, the fixed pages are still drafts. --}}
    <x-slot:header>
        <x-site-header :menu="$headerMenu" current-path="hakkimizda/tarihcemiz" />
    </x-slot:header>

    <x-section>
        <x-container>
            <p class="text-sm font-semibold text-navy-mid">Tasarım sistemi</p>
            <h1 class="mt-2 max-w-3xl text-3xl tracking-tight text-navy">MÜMDER bileşen vitrini</h1>
            <p class="mt-4 max-w-2xl text-lg text-ink-muted">Marmara Üniversitesi Mezunları Derneği'nin internet sitesinde kullanılan renkler, yazı ölçeği, boşluklar, ikonlar ve bileşenler. Site bu değerlerin dışına çıkmaz.</p>

            <nav aria-label="Bu sayfadaki bölümler" class="mt-8">
                <ul class="flex flex-wrap gap-x-6 gap-y-2">
                    @foreach (['ornek-ana-sayfa' => 'Örnek ana sayfa', 'renkler' => 'Renkler', 'yazi-olcegi' => 'Yazı ölçeği', 'bosluk' => 'Boşluk ölçeği', 'yuzey' => 'Köşe ve gölge', 'ikonlar' => 'İkonlar', 'kartlar' => 'Kartlar', 'haber-listesi' => 'Haber listesi', 'kayan-alan' => 'Kayan alan', 'kisi-karti' => 'Kişi kartı', 'gorsel' => 'Görsel', 'ust-menu' => 'Üst menü ve düğmeler', 'sayfa-basligi' => 'Şerit başlık ve sayfa yolu', 'bantlar' => 'Bantlar', 'sayilarla-ve-alinti' => 'Sayılarla bandı ve alıntı', 'formlar' => 'Formlar', 'metin-govdesi' => 'Metin gövdesi', 'alt-bilgi' => 'Alt bilgi'] as $anchor => $label)
                        <li>
                            <a href="#{{ $anchor }}" class="inline-flex min-h-11 items-center font-medium text-navy underline underline-offset-4 transition-colors hover:text-navy-dark">{{ $label }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        </x-container>
    </x-section>

    <x-section class="border-t border-line" labelledby="ornek-ana-sayfa-baslik" id="ornek-ana-sayfa">
        <x-container>
            <p class="text-sm font-semibold text-navy-mid">Bileşim</p>
            <h2 id="ornek-ana-sayfa-baslik" class="mt-2 max-w-3xl text-3xl tracking-tight text-navy">Örnek ana sayfa</h2>
            <p class="mt-3 max-w-2xl text-lg text-ink-muted">Sayfanın en üstündeki üst menü sitenin gerçek menüsüdür. Aşağıda ana sayfa, bölümlerinin sırasıyla kurulmuştur: kayan alan, Sayılarla MÜMDER, Son Haberler, Neler Sunuyoruz, Başkan'dan Mesaj, kamu yararı şeridi ve üyelik bandı. Haberler ve kamu yararı metni sitenin gerçek içeriğidir; "Yer tutucu" yazan bölümlerin içeriği henüz girilmemiştir. Sayfanın en altındaki alt bilgi de gerçektir.</p>

            @if ($slides !== [])
                <x-slider :slides="$slides" label="Öne çıkan haberler" :level="3" class="mt-8" />
            @endif
        </x-container>
    </x-section>

    <x-stat-band title="Sayılarla MÜMDER" :stats="$stats" :level="3">
        @if (collect($content->stats())->contains('placeholder', true))
            <x-slot:eyebrow>{!! $placeholderNote(true) !!}</x-slot:eyebrow>
        @endif
    </x-stat-band>

    <x-section tone="muted" labelledby="son-haberler-baslik">
        <x-container>
            <div class="flex items-end justify-between gap-4">
                <div>
                    <div class="mb-3 h-px w-6 bg-navy-mid"></div>
                    <p class="text-sm font-medium text-navy-mid">Haberler</p>
                    <h3 id="son-haberler-baslik" class="mt-1 text-3xl tracking-tight text-navy">Son Haberler</h3>
                </div>
                <a href="/medya/haberler" class="inline-flex min-h-11 items-center gap-2 whitespace-nowrap font-medium text-navy underline decoration-transparent decoration-2 underline-offset-4 transition-colors duration-200 hover:decoration-current">
                    Tüm haberler
                    <x-icon name="arrow-right" class="size-4" />
                </a>
            </div>

            <x-news-layout :posts="$sample" :level="4" class="mt-8" />
        </x-container>
    </x-section>

    <x-section labelledby="neler-sunuyoruz-baslik">
        <x-container>
            @if (collect($services)->contains('placeholder', true))
                {!! $placeholderNote() !!}
            @endif
            <div class="mb-3 h-px w-6 bg-navy-mid"></div>
            <p class="text-sm font-medium text-navy-mid">Hizmetler</p>
            <h3 id="neler-sunuyoruz-baslik" class="mt-1 text-3xl tracking-tight text-navy">Neler Sunuyoruz</h3>

            <ul role="list" class="mt-8 grid gap-x-12 md:grid-cols-2">
                @foreach ($services as $service)
                    <li class="relative border-t border-line py-6 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-navy">
                        <h4 class="font-serif text-xl font-semibold text-navy">
                            @if (filled($service['link']))
                                <a href="{{ $service['link'] }}" class="underline decoration-transparent decoration-2 underline-offset-4 transition-colors duration-200 after:absolute after:inset-0 hover:decoration-current focus-visible:outline-none">{{ $service['title'] }}</a>
                            @else
                                {{ $service['title'] }}
                            @endif
                        </h4>
                        <p class="mt-2 text-base">{{ $service['description'] }}</p>
                    </li>
                @endforeach
            </ul>
        </x-container>
    </x-section>

    <x-section tone="muted" labelledby="baskandan-mesaj-baslik">
        <x-container>
            <div class="mx-auto max-w-3xl">
                @if ($president['placeholder'])
                    {!! $placeholderNote() !!}
                @endif
                <h3 id="baskandan-mesaj-baslik" class="text-3xl tracking-tight text-navy">Başkan'dan Mesaj</h3>

                <x-quote
                    class="mt-8"
                    :text="$president['quote']"
                    :name="$president['name']"
                    :role="$president['title']"
                    :photo-src="$president['photoUrl']"
                    :photo-alt="(string) $homepage->president_photo_alt"
                    href="/hakkimizda/baskandan-mesaj"
                />
            </div>
        </x-container>
    </x-section>

    <x-band tone="white" title="Kamu yararına çalışan dernek" :text="$content->publicBenefitText()" :level="3" />

    <x-band tone="tint" title="Aramıza katılın" text="MÜMDER'e üye olun, mezunlar topluluğunun bir parçası olun." :level="3">
        <x-slot:actions>
            <x-button href="/uye-ol">Üye Ol</x-button>
        </x-slot:actions>
    </x-band>

    <x-section id="renkler" labelledby="renkler-baslik">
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

    <x-section tone="muted" id="yazi-olcegi" labelledby="yazi-olcegi-baslik">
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

    <x-section id="bosluk" labelledby="bosluk-baslik">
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

    <x-section tone="muted" id="yuzey" labelledby="yuzey-baslik">
        <x-container>
            <h2 id="yuzey-baslik" class="text-3xl tracking-tight text-navy">Köşe ve gölge</h2>
            <p class="mt-3 max-w-2xl text-lg text-ink-muted">Köşeler yumuşatılmıştır ama yuvarlak değildir. Gölge yalnız açılan menü panellerinde vardır; kartlarda ve bantlarda yoktur.</p>

            <ul class="mt-8 grid gap-4 sm:grid-cols-3">
                <li class="rounded-sm border border-line bg-white p-6">
                    <p class="font-semibold text-ink">sm · 4 px</p>
                    <p class="mt-1 text-sm text-ink-muted">Etiket, rozet ve küçük öğeler.</p>
                </li>
                <li class="rounded-md border border-line bg-white p-6">
                    <p class="font-semibold text-ink">md · 6 px</p>
                    <p class="mt-1 text-sm text-ink-muted">Kart, görsel, düğme ve form alanları.</p>
                </li>
                <li class="rounded-md border border-line bg-white p-6 shadow-card">
                    <p class="font-semibold text-ink">Panel gölgesi</p>
                    <p class="mt-1 text-sm text-ink-muted">Yalnız açılır menü panelleri.</p>
                </li>
            </ul>
        </x-container>
    </x-section>

    <x-section id="ikonlar" labelledby="ikonlar-baslik">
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
    <x-section tone="muted" id="kartlar" labelledby="kartlar-baslik">
        <x-container>
            <h2 id="kartlar-baslik" class="text-3xl tracking-tight text-navy">Kartlar</h2>
            <p class="mt-3 max-w-2xl text-lg text-ink-muted">Sitede tek bir kart vardır: görsel, tarih, başlık ve özet. Kartın tamamı tıklanır; üzerine gelince ya da klavyeyle gelince başlığın altı çizilir, görsel hafifçe büyür ve odak halkası kartın çevresini sarar. Görsel yoksa kart lacivert zeminde yazıya döner.</p>

            @if ($showCards)
                <h3 class="mt-10 text-xl text-navy">Varsayılan kart</h3>
                <p class="mt-2 max-w-2xl text-ink-muted">Görselli, görselsiz ve çok uzun başlıklı üç kart yan yana: başlık ve özet üç satırda kesilir, kartlar aynı yükseklikte kalır.</p>
                <x-grid cols="3" class="mt-6">
                    <li>
                        <x-card
                            :href="$photoA->url()"
                            :title="$photoA->title"
                            :date="$photoA->published_at"
                            :excerpt="$photoA->excerptText()"
                            :image-src="$photoA->coverUrl('960')"
                            :image-srcset="$photoA->coverSrcset()"
                            :image-alt="(string) $photoA->cover_alt"
                            :level="4"
                        />
                    </li>
                    <li>
                        <x-card
                            :href="$textB->url()"
                            :title="$textB->title"
                            :date="$textB->published_at"
                            :excerpt="$textB->excerptText()"
                            :level="4"
                        />
                    </li>
                    <li>
                        <x-card
                            :href="$longPost->url()"
                            :title="$longPost->title"
                            :date="$longPost->published_at"
                            :excerpt="$longPost->excerptText()"
                            :image-src="$longPost->coverUrl('960')"
                            :image-srcset="$longPost->coverSrcset()"
                            :image-alt="(string) $longPost->cover_alt"
                            :level="4"
                        />
                    </li>
                </x-grid>

                <h3 class="mt-12 text-xl text-navy">Öne çıkan kart</h3>
                <p class="mt-2 max-w-2xl text-ink-muted">Dergi düzeninin büyük kartı: büyük görsel ve 2xl başlık.</p>
                <x-grid cols="2" class="mt-6">
                    <li>
                        <x-card
                            variant="feature"
                            :href="$photoD->url()"
                            :title="$photoD->title"
                            :date="$photoD->published_at"
                            :excerpt="$photoD->excerptText()"
                            :image-src="$photoD->coverUrl('960')"
                            :image-srcset="$photoD->coverSrcset()"
                            :image-alt="(string) $photoD->cover_alt"
                            image-sizes="(min-width: 64rem) 36rem, (min-width: 40rem) 50vw, 100vw"
                            :level="4"
                        />
                    </li>
                    <li>
                        <x-card
                            variant="feature"
                            :href="$textE->url()"
                            :title="$textE->title"
                            :date="$textE->published_at"
                            :excerpt="$textE->excerptText()"
                            :level="4"
                        />
                    </li>
                </x-grid>

                <h3 class="mt-12 text-xl text-navy">Yatay kart</h3>
                <p class="mt-2 max-w-2xl text-ink-muted">Listelerde kullanılan küçük kart: solda 4:3 görsel, sağda tarih ve başlık. Özet yoktur.</p>
                <x-grid cols="2" class="mt-6">
                    <li>
                        <x-card
                            variant="compact"
                            :href="$photoF->url()"
                            :title="$photoF->title"
                            :date="$photoF->published_at"
                            :image-src="$photoF->coverUrl('480')"
                            :image-alt="(string) $photoF->cover_alt"
                            :level="4"
                        />
                    </li>
                    <li>
                        <x-card
                            variant="compact"
                            :href="$textG->url()"
                            :title="$textG->title"
                            :date="$textG->published_at"
                            :level="4"
                        />
                    </li>
                </x-grid>
            @else
                <p class="mt-8 text-ink-muted">Kartları göstermek için yayımlanmış bir haber gerekir.</p>
            @endif
        </x-container>
    </x-section>

    <x-section id="haber-listesi" labelledby="haber-listesi-baslik">
        <x-container>
            <h2 id="haber-listesi-baslik" class="text-3xl tracking-tight text-navy">Haber listesi</h2>
            <p class="mt-3 max-w-2xl text-lg text-ink-muted">Dergi düzeni: solda büyük bir haber, sağda üç küçük haber. Tablette büyük haber üstte, küçükler iki sütunda; telefonda hepsi tek sütunda. Haber sayısı dörtten azsa düzen kendiliğinden toparlanır: tek haber en fazla 768 piksel genişliğinde kalır.</p>

            @if ($newsThree->isNotEmpty() && $newsOne->isNotEmpty())
                <h3 class="mt-10 text-xl text-navy">Üç haberle</h3>
                <x-news-layout :posts="$newsThree" :level="4" class="mt-6" />

                <h3 class="mt-12 text-xl text-navy">Tek haberle</h3>
                <x-news-layout :posts="$newsOne" :level="4" class="mt-6" />
            @else
                <p class="mt-8 text-ink-muted">Bu örnekler için fotoğraflı, yayımlanmış haberler gerekir.</p>
            @endif
        </x-container>
    </x-section>

    <x-section tone="muted" id="kayan-alan" labelledby="kayan-alan-baslik">
        <x-container>
            <h2 id="kayan-alan-baslik" class="text-3xl tracking-tight text-navy">Kayan alan</h2>
            <p class="mt-3 max-w-2xl text-lg text-ink-muted">Öne çıkan haberler yedi saniyede bir kendiliğinden değişir. Fare üzerindeyken, odak alanın içindeyken ve "Durdur" seçildiğinde durur. Odak içerideyken sol ve sağ ok tuşlarıyla gezilir. Hareketi azaltma tercihi açıksa hiçbir zaman kendiliğinden değişmez.</p>

            @if ($sliderPosts->count() >= 2)
                <h3 class="mt-10 text-xl text-navy">Kapaksız haber</h3>
                <p class="mt-2 max-w-2xl text-ink-muted">Kapak görseli olmayan haberde metin paneli tüm genişliği alır ve başlık daha büyük yazılır.</p>
                <x-slider
                    :slides="[$slideOf($sliderPosts[0], false), $slideOf($sliderPosts[1], false)]"
                    label="Kapaksız haberler"
                    :level="4"
                    class="mt-6"
                />
            @endif
        </x-container>
    </x-section>

    <x-section id="kisi-karti" labelledby="kisi-karti-baslik">
        <x-container>
            <h2 id="kisi-karti-baslik" class="text-3xl tracking-tight text-navy">Kişi kartı</h2>
            <p class="mt-3 max-w-2xl text-lg text-ink-muted">Kare fotoğraf, ad ve görev. Fotoğrafı olmayan kişide adın baş harfleri gösterilir. Telefonda iki, tablette üç, geniş ekranda dört ya da beş sütun.</p>

            @if ($people->isNotEmpty())
                <h3 class="mt-10 text-xl text-navy">Yönetim Kurulu üyeleri</h3>
                <x-grid cols="5" mobile="2" class="mt-6">
                    @foreach ($people as $member)
                        <li>
                            <x-person-card
                                :name="$member->person->name"
                                :role="$member->role"
                                :photo-src="$member->person->photoUrl('480')"
                            />
                        </li>
                    @endforeach
                </x-grid>

                <h3 class="mt-12 text-xl text-navy">Bağlantılı kişi kartı</h3>
                <p class="mt-2 max-w-2xl text-ink-muted">Bağlantı verildiğinde kartın tamamı tıklanır.</p>
                <x-grid cols="5" mobile="2" class="mt-6">
                    @foreach ($people->take(2) as $member)
                        <li>
                            <x-person-card
                                :name="$member->person->name"
                                :role="$member->role"
                                :photo-src="$member->person->photoUrl('480')"
                                href="/hakkimizda/yonetim-kurulu"
                            />
                        </li>
                    @endforeach
                </x-grid>
            @else
                <p class="mt-8 text-ink-muted">Kişi kartlarını göstermek için Yönetim Kurulu üyeleri gerekir.</p>
            @endif
        </x-container>
    </x-section>

    <x-section tone="muted" id="gorsel" labelledby="gorsel-baslik">
        <x-container>
            <h2 id="gorsel-baslik" class="text-3xl tracking-tight text-navy">Görsel</h2>
            <p class="mt-3 max-w-2xl text-lg text-ink-muted">Her görselin yeri önceden ayrılır, sayfa yüklenirken kayma olmaz. Ekranın altındaki görseller kaydırıldıkça yüklenir; sayfanın üstündeki ilk görsel hemen yüklenir. Görselin yanında aynı metin (kartın başlığı gibi) yazılıysa görsel açıklaması boş bırakılır.</p>

            @if ($photoA)
                <ul role="list" class="mt-8 grid items-start gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <li>
                        <figure>
                            <div class="aspect-3/2 overflow-hidden rounded-md bg-sky">
                                <x-image :src="$photoA->coverUrl('960')" :srcset="$photoA->coverSrcset()" sizes="(min-width: 64rem) 24rem, (min-width: 40rem) 50vw, 100vw" :alt="(string) $photoA->cover_alt" class="size-full object-cover" />
                            </div>
                            <figcaption class="mt-3 text-sm text-ink-muted">3:2, kaydırıldıkça yüklenir. Haber kapağı.</figcaption>
                        </figure>
                    </li>
                    <li>
                        <figure>
                            <div class="aspect-4/3 overflow-hidden rounded-md bg-sky">
                                <x-image :src="$photoA->coverUrl('480')" :alt="(string) $photoA->cover_alt" class="size-full object-cover" />
                            </div>
                            <figcaption class="mt-3 text-sm text-ink-muted">4:3, küçük görsel için daha küçük dosya.</figcaption>
                        </figure>
                    </li>
                    <li>
                        <figure>
                            <div class="aspect-square overflow-hidden rounded-md bg-sky">
                                <x-image :src="$photoA->coverUrl('480')" :alt="(string) $photoA->cover_alt" class="size-full object-cover object-top" />
                            </div>
                            <figcaption class="mt-3 text-sm text-ink-muted">1:1, kişi fotoğrafı gibi kare kesim.</figcaption>
                        </figure>
                    </li>
                </ul>
            @else
                <p class="mt-8 text-ink-muted">Görseli göstermek için kapak görseli olan bir haber gerekir.</p>
            @endif
        </x-container>
    </x-section>

    <x-section id="ust-menu" labelledby="ust-menu-baslik">
        <x-container>
            <h2 id="ust-menu-baslik" class="text-3xl tracking-tight text-navy">Üst menü ve düğmeler</h2>
            <p class="mt-3 max-w-2xl text-lg text-ink-muted">Üst menü, bu sayfanın en üstündeki gerçek menüdür ve yönetim panelindeki menüden kurulur. Hakkımızda altındaki "Tarihçemiz", geçerli sayfa olarak işaretlenmiştir.</p>

            <h3 class="mt-10 text-xl text-navy">Düğme</h3>
            <p class="mt-2 max-w-2xl text-ink-muted">Adresi varsa bağlantı, yoksa düğme olarak basılır. Üst menüde ve mobil menüde 44 piksel, formlarda ve çekmecede 48 piksel yüksekliktedir.</p>

            <ul class="mt-6 divide-y divide-line border-y border-line">
                @foreach ([['solid', 'Dolu', 'Ana eylem: Destek Ol, Gönder.'], ['outline', 'Çerçeveli', 'İkincil eylem: Üye Ol, Menü.'], ['text', 'Metin', 'Sayfa içi bağlantı gibi eylem: Tümünü gör.']] as [$variant, $name, $use])
                    <li class="grid items-center gap-x-6 gap-y-4 py-5 md:grid-cols-3">
                        <div>
                            <p class="font-semibold text-ink">{{ $name }}</p>
                            <p class="mt-1 text-sm text-ink-muted">{{ $use }}</p>
                        </div>
                        <div class="flex items-center gap-4">
                            <x-button :variant="$variant" href="#ust-menu">{{ $name }}</x-button>
                            <span class="text-sm text-ink-muted">Büyük, 48 px</span>
                        </div>
                        <div class="flex items-center gap-4">
                            <x-button :variant="$variant" size="sm" href="#ust-menu">{{ $name }}</x-button>
                            <span class="text-sm text-ink-muted">Küçük, 44 px</span>
                        </div>
                    </li>
                @endforeach
            </ul>

            <h3 class="mt-10 text-xl text-navy">Davranış</h3>
            <dl class="mt-4 grid gap-x-10 gap-y-6 md:grid-cols-2">
                @foreach ([
                    ['Geniş ekran (1024 px ve üstü)', 'Logo, altı başlık ve sağda iki düğme tek satırdadır. Hakkımızda gibi iki kademeli başlık açılır panelde kolonlar halinde, diğerleri tek kolonlu listeyle açılır. Menü yönetim panelinde bir açıklama girilmişse panelin sağında tanıtım kutusu çıkar; açıklama yoksa kutu yoktur.'],
                    ['Açma ve kapama', 'Tıklama, Enter ve Space ile açılır; fareyle gelinen cihazlarda üzerine gelince de açılır. Esc, menü dışına tıklama ve odağın menüden çıkması kapatır. Esc odağı açan düğmeye geri verir. Aynı anda tek menü açıktır.'],
                    ['Dar ekran (1024 px altı)', 'Logo, "Menü" ve küçük "Destek Ol" görünür. "Menü" tam ekran çekmece açar: başlıklar akordeon, düğmeler en altta. Çekmece açıkken arkadaki sayfa kaymaz, odak çekmecenin içinde kalır; Esc ve "Kapat" onu kapatır.'],
                    ['Geçerli sayfa', 'Bulunulan sayfanın bağlantısı ekran okuyuculara geçerli sayfa olarak bildirilir ve görsel olarak da işaretlenir. Altında geçerli sayfa bulunan başlığın altı lacivert çizgiyle çizilir.'],
                ] as [$term, $text])
                    <div class="border-t border-line pt-4">
                        <dt class="font-serif text-lg font-semibold text-navy">{{ $term }}</dt>
                        <dd class="mt-2 text-ink">{{ $text }}</dd>
                    </div>
                @endforeach
            </dl>

            <p class="mt-8">
                <x-button variant="outline" class="max-sm:h-auto max-sm:py-2 max-sm:whitespace-normal" href="{{ route('onizleme.cerceve', ['genislik' => 375, 'yol' => '/_onizleme/bilesenler'], false) }}">
                    Bu sayfayı 375 piksel genişlikte aç
                    <x-icon name="arrow-right" class="size-4" />
                </x-button>
            </p>
        </x-container>
    </x-section>

    <x-section tone="muted" id="sayfa-basligi" labelledby="sayfa-basligi-baslik">
        <x-container>
            <h2 id="sayfa-basligi-baslik" class="text-3xl tracking-tight text-navy">Şerit başlık ve sayfa yolu</h2>
            <p class="mt-3 max-w-2xl text-lg text-ink-muted">İç sayfaların başlığı ince bir şerittir: sayfa yolu, sayfanın tek H1'i ve tek satırlık açıklama. Görsel ve yüksek blok yoktur. "Ana Sayfa" sayfa yoluna kendiliğinden eklenir; son öğe bulunulan sayfadır ve bağlantı değildir.</p>

            <h3 class="mt-10 text-xl text-navy">Yönetim Kurulu sayfası</h3>
            <p class="mt-2 max-w-2xl text-ink-muted">Bu sayfanın kendi H1'i olduğu için örnekte başlık bir alt başlık düzeyinde basılır; gerçek sayfalarda H1'dir.</p>
            <div class="mt-6 overflow-hidden rounded-md border border-line">
                <x-page-header title="Yönetim Kurulu" lead="Derneğimizin güncel yönetim kurulu üyeleri." :breadcrumbs="$pageTrail" :level="4" />
            </div>

            <h3 class="mt-12 text-xl text-navy">Açıklamasız ve tek düzeyli</h3>
            <div class="mt-6 overflow-hidden rounded-md border border-line">
                <x-page-header title="Haberler" :breadcrumbs="[['label' => 'Haberler', 'url' => null]]" :level="4" />
            </div>
        </x-container>
    </x-section>

    <x-section id="bantlar" labelledby="bantlar-baslik">
        <x-container>
            <h2 id="bantlar-baslik" class="text-3xl tracking-tight text-navy">Bantlar</h2>
            <p class="mt-3 max-w-2xl text-lg text-ink-muted">Kamu yararı şeridi ve üyelik bandı tek bileşenle kurulur. Yalnız zemin rengi vardır; kutu, gölge ya da süs yoktur. Eylem verilirse başlık solda, eylem sağda durur (telefonda alt alta); verilmezse tek ortalı blok olur. Lacivert zeminde düğme kullanılmaz, çünkü düğmeler de lacivert.</p>

            <div class="mt-10 space-y-8">
                @foreach ([
                    ['white', 'Beyaz', 'Kamu yararı şeridi: alt ve üstte ince çizgi.'],
                    ['muted', 'Açık gri', 'Beyaz bölümler arasında soluk bir ayrım.'],
                    ['navy', 'Lacivert', 'Yalnız metinli; beyaz metin ve beyaz odak halkası.'],
                ] as [$tone, $name, $use])
                    <div>
                        <h3 class="text-xl text-navy">{{ $name }}</h3>
                        <p class="mt-1 text-ink-muted">{{ $use }}</p>
                        <div class="mt-4 overflow-hidden rounded-md border border-line">
                            <x-band :tone="$tone" :id="'band-ornek-'.$tone" title="Kamu yararına çalışan dernek" :text="$content->publicBenefitText()" :level="4" />
                        </div>
                    </div>
                @endforeach

                <div>
                    <h3 class="text-xl text-navy">Açık ton ve eylemli</h3>
                    <p class="mt-1 text-ink-muted">Üyelik bandı: footer'ın hemen üstünde durur.</p>
                    <div class="mt-4 overflow-hidden rounded-md border border-line">
                        <x-band tone="tint" id="band-ornek-eylemli" title="Aramıza katılın" text="MÜMDER'e üye olun, mezunlar topluluğunun bir parçası olun." :level="4">
                            <x-slot:actions>
                                <x-button href="/uye-ol">Üye Ol</x-button>
                            </x-slot:actions>
                        </x-band>
                    </div>
                </div>
            </div>
        </x-container>
    </x-section>

    <x-section tone="muted" id="sayilarla-ve-alinti" labelledby="sayilarla-ve-alinti-baslik">
        <x-container>
            <h2 id="sayilarla-ve-alinti-baslik" class="text-3xl tracking-tight text-navy">Sayılarla bandı ve alıntı</h2>
            <p class="mt-3 max-w-2xl text-lg text-ink-muted">İkisi de <a href="#ornek-ana-sayfa" class="font-medium text-navy underline underline-offset-4 hover:text-navy-dark">Örnek ana sayfa</a> bileşiminde görülür.</p>

            <dl class="mt-8 grid gap-x-10 gap-y-6 md:grid-cols-2">
                @foreach ([
                    ['Sayılarla MÜMDER', 'Sayfanın en güçlü anıdır: koyu lacivert zemin, beyaz serif rakamlar, rakamların altında açık renkli küçük etiketler. Rakamlar aralarında ince çizgilerle ayrılır. Telefonda ve tablette iki sütun, 1024 pikselden itibaren tek satırdır. Ekran okuyucu önce etiketi, sonra rakamı okur.'],
                    ['Başkan alıntısı', 'Büyük serif alıntı, en fazla 768 piksel genişlikte; açılış tırnağı süs değil, metindir ve ekran okuyucuya okunmaz. Altında 64 piksellik yuvarlak fotoğraf, ad, görev ve "Mesajın tamamı" bağlantısı. Fotoğraf yoksa adın baş harfleri gösterilir.'],
                ] as [$term, $text])
                    <div class="border-t border-line pt-4">
                        <dt class="font-serif text-lg font-semibold text-navy">{{ $term }}</dt>
                        <dd class="mt-2 text-ink">{{ $text }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-container>
    </x-section>

    <x-section id="formlar" labelledby="formlar-baslik">
        <x-container>
            <h2 id="formlar-baslik" class="text-3xl tracking-tight text-navy">Formlar</h2>
            <p class="mt-3 max-w-2xl text-lg text-ink-muted">Her alanın görünür bir adı vardır; zorunlu alan "(zorunlu)" diye yazılır. Alanlar 48 piksel yüksekliğinde ve 16 piksel yazıdadır. Hata iletisi alanın hemen altında, "Hata:" sözcüğüyle başlar; kırmızı renk tek başına gösterge değildir. Aşağıdaki alanlar hiçbir yere gönderilmez.</p>

            <div class="mt-10 grid gap-x-10 gap-y-12 lg:grid-cols-2">
                <div>
                    <h3 class="text-xl text-navy">Hatasız hâl</h3>
                    <div class="mt-6 space-y-6">
                        <x-form.input name="ornek_ad" label="Ad Soyad" :required="true" autocomplete="name" value="Ayşe Yılmaz" />
                        <x-form.input name="ornek_eposta" label="E-posta" type="email" :required="true" autocomplete="email" help="Size bu adresten dönüş yapacağız." value="ayse@ornek.org" />
                        <x-form.input name="ornek_telefon" label="Telefon" type="tel" autocomplete="tel" help="İsteğe bağlı; yalnız rakam yazmanız yeterli." />
                        <x-form.select name="ornek_konu" label="Konu" :options="$topics" placeholder="Seçiniz" :required="true" value="burs" />
                        <x-form.textarea name="ornek_mesaj" label="İletiniz" :required="true" value="Burs başvurusu için hangi belgelerin gerektiğini öğrenmek istiyorum." />
                        <x-form.radio-group name="ornek_yol" label="Size nasıl ulaşalım?" :options="$contactWays" :required="true" value="eposta" />
                        <x-form.checkbox name="ornek_duyuru" label="Etkinlik duyurularını e-posta ile almak istiyorum." help="Dilediğiniz zaman vazgeçebilirsiniz." :checked="true" />
                        <x-button type="button">Gönder</x-button>
                    </div>
                </div>

                <div>
                    <h3 class="text-xl text-navy">Hatalı hâl</h3>
                    <div class="mt-6 space-y-6">
                        <x-alert tone="danger" title="Form gönderilemedi">Aşağıda işaretli altı alanı düzeltip yeniden deneyin.</x-alert>
                        <x-form.input name="hata_ad" label="Ad Soyad" :required="true" autocomplete="off" error="Ad ve soyadınızı yazın." />
                        <x-form.input name="hata_eposta" label="E-posta" type="email" :required="true" autocomplete="off" help="Size bu adresten dönüş yapacağız." value="ayse@" error="Geçerli bir e-posta adresi yazın, örneğin ad@ornek.org." />
                        <x-form.input name="hata_telefon" label="Telefon" type="tel" autocomplete="off" help="İsteğe bağlı; yalnız rakam yazmanız yeterli." />
                        <x-form.select name="hata_konu" label="Konu" :options="$topics" placeholder="Seçiniz" :required="true" error="Bir konu seçin." />
                        <x-form.textarea name="hata_mesaj" label="İletiniz" :required="true" value="Merhaba" error="İletiniz en az 20 karakter olmalıdır." />
                        <x-form.radio-group name="hata_yol" label="Size nasıl ulaşalım?" :options="$contactWays" :required="true" error="Bir iletişim yolu seçin." />
                        <x-form.checkbox name="hata_onay" label="Başvuru koşullarını okudum." :required="true" error="Devam etmek için bu kutuyu işaretleyin." />
                        <x-button type="button">Gönder</x-button>
                    </div>
                </div>
            </div>

            <h3 class="mt-16 text-xl text-navy">Sonuç iletileri</h3>
            <p class="mt-2 max-w-2xl text-ink-muted">Başarı iletisi "durum", hata iletisi "uyarı" olarak ekran okuyucuya bildirilir. İkisi de durumu sözcükle söyler.</p>
            <div class="mt-6 grid gap-6 lg:grid-cols-2">
                <x-alert tone="success">Başvurunuz alındı. En kısa sürede size dönüş yapacağız.</x-alert>
                <x-alert tone="danger">İletiniz şu anda gönderilemedi. Birkaç dakika sonra yeniden deneyin.</x-alert>
            </div>
        </x-container>
    </x-section>

    <x-section tone="muted" id="metin-govdesi" labelledby="metin-govdesi-baslik">
        <x-container>
            <h2 id="metin-govdesi-baslik" class="text-3xl tracking-tight text-navy">Metin gövdesi</h2>
            <p class="mt-3 max-w-2xl text-lg text-ink-muted">Haberlerin ve sayfaların metni yönetim panelindeki editörden gelir. Her basımda temizlenir ve satır uzunluğu okunaklı kalacak şekilde 65 karakter civarında tutulur.</p>

            <div class="mt-8 rounded-md border border-line bg-white p-4 md:p-10">
                <x-rich-text :html="$sampleBody" />
            </div>
        </x-container>
    </x-section>

    <x-section id="alt-bilgi-aciklama" labelledby="alt-bilgi-baslik">
        <x-container>
            <h2 id="alt-bilgi-baslik" class="text-3xl tracking-tight text-navy">Alt bilgi</h2>
            <p class="mt-3 max-w-2xl text-lg text-ink-muted">Bu sayfanın en altındaki <a href="#alt-bilgi" class="font-medium text-navy underline underline-offset-4 hover:text-navy-dark">alt bilgi</a> gerçektir: lacivert zeminde beyaz metin.</p>

            <dl class="mt-8 grid gap-x-10 gap-y-6 md:grid-cols-2">
                @foreach ([
                    ['Kurum ve iletişim', 'Kurum sütununda logo, tam unvan ve adres; iletişim sütununda telefon, e-posta ve sosyal medya hesapları bulunur. Hepsi yönetim panelindeki ayarlardan gelir; boş ya da geçersiz hesap gösterilmez.'],
                    ['Menü sütunları', 'Yönetim panelinde alt öğesi olan her alt bilgi menüsü öğesi bir sütun olur ve başlığı öğenin adıdır. Alt öğesi olmayan öğeler en alt satırda, telif satırının yanında sıralanır.'],
                ] as [$term, $text])
                    <div class="border-t border-line pt-4">
                        <dt class="font-serif text-lg font-semibold text-navy">{{ $term }}</dt>
                        <dd class="mt-2 text-ink">{{ $text }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-container>
    </x-section>

    <x-slot:footer>
        <x-site-footer id="alt-bilgi" :menu="$footerMenu" />
    </x-slot:footer>
</x-layouts::site>
