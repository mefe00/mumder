{{--
    Fixed page, template "contact": the association's contact details and contact form.
    Data: $page, $body (cleaned HTML), $breadcrumbs, $sectionNav, $contact {name, address, phone, email; null when empty or a placeholder},
    $socials (list of {key, label, url}).
    A navy card carries the name and the address; phone and e-mail are white cards beside it, each printed only when it has a value.
    The social accounts are pills with the account's mark and name. The map opens at the MÜMDER place in Google Maps.
--}}
@php
    // $hasBody comes from PageData (false for an empty body or the seeder's stand-in text): no body box then.
    $hasBody = $hasBody ?? filled(trim(strip_tags($body)));
    $hasMain = $contact['name'] || $contact['address'];
    $hasSide = $contact['phone'] || $contact['email'];
    $isEmpty = ! $hasMain && ! $hasSide && $socials === [];
    $cardLabel = 'text-base font-semibold text-gold-deep';
    $cardLink = 'inline-flex min-h-11 items-center font-serif text-xl font-semibold break-all text-navy underline decoration-gold decoration-2 underline-offset-4 transition-colors duration-200 hover:text-gold-deep md:text-2xl';
@endphp
<x-page-shell :page="$page" :breadcrumbs="$breadcrumbs" :section-nav="$sectionNav">
    @if ($hasBody)
        <x-rich-text :html="$body" :lead="true" />
    @endif

    @if ($isEmpty)
        <div @class(['mt-8' => $hasBody, 'max-w-4xl' => true])>
            @include('pages.page.partials.empty', ['message' => 'İletişim bilgilerimiz bu sayfada yayınlanacak.', 'linkUrl' => '/', 'linkLabel' => 'Ana sayfaya dön'])
        </div>
    @else
        <section aria-labelledby="iletisim-bilgileri" @class(['mt-10 md:mt-14' => $hasBody])>
            <h2 id="iletisim-bilgileri" class="font-serif text-2xl text-navy">İletişim Bilgileri</h2>

            <div @class(['mt-8 grid gap-6', 'lg:grid-cols-12' => $hasMain && $hasSide, 'md:grid-cols-2' => ! $hasMain && $contact['phone'] && $contact['email']])>
                @if ($hasMain)
                    <div data-surface="dark" @class(['ground-navy rounded-xl p-8 text-white shadow-panel md:p-10', 'lg:col-span-7' => $hasSide])>
                        @if ($contact['name'])
                            <h3 class="font-serif text-2xl break-words text-white">{{ $contact['name'] }}</h3>
                        @endif
                        @if ($contact['address'])
                            <p class="mt-6 text-base font-semibold text-gold-light">Adres</p>
                            <address class="mt-1 text-lg whitespace-pre-line text-white not-italic">{{ $contact['address'] }}</address>
                        @endif
                    </div>
                @endif

                @if ($hasSide)
                    <div @class(['grid gap-6 content-start', 'lg:col-span-5' => $hasMain, 'md:grid-cols-2' => ! $hasMain && $contact['phone'] && $contact['email']])>
                        @if ($contact['phone'])
                            <div class="rounded-xl bg-white p-6 shadow-card ring-1 ring-line-cool md:p-8">
                                <p class="{{ $cardLabel }}">Telefon</p>
                                <a href="tel:{{ preg_replace('/[^\d+]/', '', $contact['phone']) }}" class="{{ $cardLink }}">{{ $contact['phone'] }}</a>
                            </div>
                        @endif
                        @if ($contact['email'])
                            <div class="rounded-xl bg-white p-6 shadow-card ring-1 ring-line-cool md:p-8">
                                <p class="{{ $cardLabel }}">E-posta</p>
                                <a href="mailto:{{ $contact['email'] }}" class="{{ $cardLink }}">{{ $contact['email'] }}</a>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            @if ($socials !== [])
                <div class="mt-6 rounded-xl bg-sky p-6 md:p-8">
                    <h3 class="font-serif text-xl text-navy">Bizi takip edin</h3>
                    <ul role="list" class="mt-4 flex flex-wrap gap-3">
                        @foreach ($socials as $social)
                            <li>
                                <a href="{{ $social['url'] }}" rel="noopener noreferrer" target="_blank" class="group inline-flex min-h-12 items-center gap-3 rounded-full bg-white px-5 text-base font-semibold text-navy ring-1 ring-line-cool transition duration-200 hover:bg-navy hover:text-white">
                                    <x-icon :name="$social['key']" class="size-5" />
                                    {{ $social['label'] }}
                                    <span class="sr-only">(yeni sekmede açılır)</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>
    @endif
    <section class="mt-10 md:mt-14" aria-labelledby="konum-baslik">
        <div class="mb-4 flex flex-wrap items-baseline justify-between gap-3">
            <h2 id="konum-baslik" class="font-serif text-2xl text-navy">Konum</h2>
            <a href="https://www.google.com/maps?cid=9423813257929222916" target="_blank" rel="noopener noreferrer"
                class="font-semibold text-navy underline underline-offset-4">Google Haritalar’da aç<span class="sr-only"> (yeni sekmede açılır)</span></a>
        </div>
        <iframe title="MÜMDER konumu, Google Haritalar"
            src="https://www.google.com/maps/embed?origin=mfe&amp;pb=!1m2!2m1!1sM%C3%9CMDER,+Kalenderhane,+Fatih,+%C4%B0stanbul!3m1!1str!5m1!1str"
            width="880" height="360" referrerpolicy="strict-origin-when-cross-origin"
            class="block h-72 w-full rounded-xl border-0 bg-sky md:h-96"></iframe>
    </section>
    <x-application-form :page="$page" :type="\App\Enums\PageFormType::Contact" class="mt-10 md:mt-14" />
</x-page-shell>
