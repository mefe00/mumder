{{--
    Fixed page, template "form": Burs Başvurusu, Burs Ver, Üye Ol, Destek Ol. The forms come in F6.
    Data: $page, $body (cleaned HTML), $breadcrumbs, $sectionNav, $formType (?PageFormType), $bankAccounts (donation pages only; list of
    {bank_name, branch, account_holder, iban, currency}).
    Until F6 the form's place holds a sky card that says the form will be on this page (temporary wording). A bank account is a white card
    with the IBAN grouped in fours, big, and the "IBAN'ı kopyala" button (copy-iban.js); the result is told in a polite status line.
    Destek Ol (slug "destek-ol", SPEC §4): the first choice is a big card "Burs Ver" that goes to /burs/burs-ver; the other kinds of support
    (the page text) and the accounts follow under it.
--}}
@php
    // $hasBody comes from PageData (false for an empty body or the seeder's stand-in text): no body box then.
    $hasBody = $hasBody ?? filled(trim(strip_tags($body)));
    $support = $page->slug === 'destek-ol';
    $isDonation = $formType === \App\Enums\PageFormType::Donation;
    $formName = match ($formType) {
        \App\Enums\PageFormType::Membership => 'Üyelik başvuru formu',
        \App\Enums\PageFormType::Scholarship => 'Burs başvuru formu',
        \App\Enums\PageFormType::Donation => 'Bağış taahhüt formu',
        default => 'Başvuru formu',
    };
@endphp
<x-page-shell :page="$page" :breadcrumbs="$breadcrumbs" :section-nav="$sectionNav">
    <div class="space-y-10 md:space-y-14">
        @if ($support)
            <section aria-labelledby="burs-ver-secenek" data-support-primary class="ground-deep grid overflow-hidden rounded-xl text-white shadow-panel md:grid-cols-12" data-surface="dark">
                <div class="p-8 md:col-span-8 md:p-12">
                    <span aria-hidden="true" class="title-bar bg-gold-light!"></span>
                    <h2 id="burs-ver-secenek" class="mt-4 font-serif text-3xl text-white">Burs Ver</h2>
                    <p class="mt-4 max-w-xl text-lg text-navy-line">Bir öğrencimizin eğitimine burs vererek destek olun; taahhüt formu ve hesap bilgileri Burs Ver sayfasında.</p>
                </div>
                <div class="flex items-center px-8 pb-8 md:col-span-4 md:p-10">
                    <x-button href="/burs/burs-ver" variant="gold" size="lg" class="w-full">
                        Burs Ver
                        <x-icon name="arrow-right" class="size-5" />
                    </x-button>
                </div>
            </section>
        @endif

        @if ($hasBody)
            <section @if ($support) aria-labelledby="diger-destek" @endif>
                @if ($support)
                    <span aria-hidden="true" class="title-bar"></span>
                    <h2 id="diger-destek" class="mt-4 mb-6 font-serif text-2xl text-navy">Diğer destek türleri</h2>
                @endif
                <div class="rounded-xl bg-white p-6 shadow-card ring-1 ring-line-cool md:p-10">
                    <x-rich-text :html="$body" :lead="! $support" />
                </div>
            </section>
        @endif

        @if (! $support)
            <section aria-labelledby="form-yeri" data-form-placeholder class="rounded-xl bg-sky p-8 md:p-10">
                <span aria-hidden="true" class="title-bar"></span>
                <h2 id="form-yeri" class="mt-4 font-serif text-2xl text-navy">{{ $formName }}</h2>
                <p class="mt-3 max-w-xl text-lg text-ink-muted">Başvuru formu bu sayfada yer alacak.</p>
                <div class="mt-6">
                    <x-button href="/iletisim" variant="outline">Bilgi için iletişime geçin</x-button>
                </div>
            </section>
        @endif

        @if ($bankAccounts !== [])
            <section aria-labelledby="banka-hesaplari">
                <span aria-hidden="true" class="title-bar"></span>
                <h2 id="banka-hesaplari" class="mt-4 font-serif text-2xl text-navy">Banka Hesaplarımız</h2>

                <ul role="list" class="mt-6 grid gap-6 xl:grid-cols-2">
                    @foreach ($bankAccounts as $account)
                        <li x-data="copyIban" data-iban="{{ preg_replace('/\s+/', '', $account['iban']) }}" class="flex flex-col rounded-xl bg-white p-6 shadow-card ring-1 ring-line-cool md:p-8">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <h3 class="font-serif text-xl font-semibold break-words text-navy">{{ $account['bank_name'] }}</h3>
                                @if (filled($account['currency'] ?? null))
                                    <span class="rounded-full bg-sand px-4 py-1 text-base font-semibold text-ink">{{ $account['currency'] }}</span>
                                @endif
                            </div>
                            @if (filled($account['account_holder'] ?? null))
                                <p class="mt-2 text-base text-ink-muted">{{ $account['account_holder'] }}@if (filled($account['branch'] ?? null)) · {{ $account['branch'] }}@endif</p>
                            @elseif (filled($account['branch'] ?? null))
                                <p class="mt-2 text-base text-ink-muted">{{ $account['branch'] }}</p>
                            @endif

                            <p class="mt-5 text-base font-semibold text-gold-deep">IBAN</p>
                            <p class="mt-1 rounded-md bg-paper px-3 py-3 font-mono text-base font-semibold break-words text-ink select-all ring-1 ring-line">{{ trim(chunk_split(preg_replace('/\s+/', '', $account['iban']), 4, ' ')) }}</p>

                            <div class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-2">
                                <x-button variant="outline" size="sm" x-bind="trigger">IBAN'ı kopyala</x-button>
                                <p role="status" aria-live="polite" class="min-h-6 text-base font-semibold text-navy" x-bind="status"></p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-page-shell>
