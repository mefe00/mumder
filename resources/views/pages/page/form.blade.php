{{--
    Forms and support pages. Bank accounts come from the panel's donation settings.
--}}
@php
    // $hasBody comes from PageData (false for an empty body or the seeder's stand-in text): no body box then.
    $hasBody = $hasBody ?? filled(trim(strip_tags($body)));
    $support = $page->slug === 'destek-ol';
@endphp
<x-page-shell :page="$page" :breadcrumbs="$breadcrumbs" :section-nav="$sectionNav">
    <div class="space-y-10 md:space-y-14">
        @if ($support)
            <section aria-labelledby="burs-ver-secenek" data-support-primary class="ground-deep grid overflow-hidden rounded-xl text-white shadow-panel md:grid-cols-12" data-surface="dark">
                <div class="p-8 md:col-span-8 md:p-12">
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
                    <h2 id="diger-destek" class="mt-4 mb-6 font-serif text-2xl text-navy">Diğer destek türleri</h2>
                @endif
                <div class="rounded-xl bg-white p-6 shadow-card ring-1 ring-line-cool md:p-10">
                    <x-rich-text :html="$body" :lead="! $support" />
                </div>
            </section>
        @endif

        @if ($formType !== null)
            <x-application-form :page="$page" :type="$formType" />
        @endif

        @if ($bankAccounts !== [])
            <section aria-labelledby="banka-hesaplari">
                <h2 id="banka-hesaplari" class="mt-4 font-serif text-2xl text-navy">Banka Hesaplarımız</h2>

                <ul role="list" class="mt-6 grid max-w-5xl gap-6 lg:grid-cols-2">
                    @foreach ($bankAccounts as $account)
                        @php $iban = \App\Rules\Iban::normalize($account['iban']); @endphp
                        <li x-data="copyIban" data-iban="{{ $iban }}" data-bank-account data-surface="dark"
                            data-visual-part="bank-{{ substr(hash('sha256', $iban), 0, 16) }}" data-visual-label="{{ $account['bank_name'] }}"
                            class="ground-deep flex min-w-0 flex-col rounded-xl p-5 text-white shadow-panel sm:p-8">
                            <div class="mb-5 flex items-center justify-between gap-3">
                                <span aria-hidden="true" class="flex h-8 w-11 shrink-0 items-center justify-center rounded-md bg-linear-to-br from-gold-light to-gold-deep">
                                    <span class="h-4 w-6 rounded-sm border border-navy-deep/45"></span>
                                </span>
                                @if (filled($account['currency'] ?? null))
                                    <span class="rounded-full bg-white/10 px-3 py-1 text-sm font-semibold text-white">{{ $account['currency'] }}</span>
                                @endif
                            </div>

                            <dl class="mb-5 space-y-4">
                                <div>
                                    <dt class="text-sm font-semibold text-gold-light">IBAN</dt>
                                    <dd class="mt-1 font-mono text-lg leading-snug font-semibold break-words select-all sm:text-xl">{{ implode(' ', str_split($iban, 4)) }}</dd>
                                </div>
                                @if (filled($account['account_holder'] ?? null))
                                    <div>
                                        <dt class="text-sm font-semibold text-gold-light">Hesap adı</dt>
                                        <dd class="mt-1 break-words">{{ $account['account_holder'] }}</dd>
                                    </div>
                                @endif
                                <div>
                                    <dt class="text-sm font-semibold text-gold-light">Banka</dt>
                                    <dd class="mt-1 break-words">{{ $account['bank_name'] }}@if (filled($account['branch'] ?? null)) · {{ $account['branch'] }}@endif</dd>
                                </div>
                            </dl>

                            <div class="mt-auto flex flex-wrap items-center gap-x-4 gap-y-2">
                                <x-button variant="gold" size="sm" x-bind="trigger">
                                    <x-icon name="copy" class="size-4" /> IBAN’ı kopyala
                                </x-button>
                                <p role="status" aria-live="polite" class="text-sm font-semibold text-white" x-bind="status"></p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-page-shell>
