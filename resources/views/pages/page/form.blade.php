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
                <h2 id="banka-hesaplari" class="mt-4 text-center font-serif text-2xl text-navy">Banka Hesaplarımız</h2>

                <ul role="list" @class(['mx-auto mt-6 grid max-w-5xl justify-items-center gap-6', 'lg:grid-cols-2' => count($bankAccounts) > 1])>
                    @foreach ($bankAccounts as $account)
                        @php $iban = \App\Rules\Iban::normalize($account['iban']); @endphp
                        <li x-data="copyIban" data-iban="{{ $iban }}" data-bank-account data-surface="dark"
                            data-visual-part="bank-{{ substr(hash('sha256', $iban), 0, 16) }}" data-visual-label="{{ $account['bank_name'] }}"
                            class="bank-card flex w-full min-w-0 flex-col p-4 text-white sm:p-8">
                            <div class="mb-5 flex items-start justify-between gap-3 sm:mb-8">
                                <span aria-hidden="true" class="bank-card__chip flex shrink-0 items-center justify-center rounded-md bg-linear-to-br from-gold-light to-gold-deep">
                                    <span class="h-4 w-7 rounded-sm border border-navy-deep/45"></span>
                                </span>
                                <div class="flex items-center gap-2 text-white/85">
                                    @if (filled($account['currency'] ?? null))
                                        <span class="text-xs font-semibold">{{ $account['currency'] }}</span>
                                    @endif
                                    <x-icon name="contactless" class="size-7" />
                                </div>
                            </div>

                            <dl>
                                <dt class="sr-only">IBAN</dt>
                                <dd dir="ltr" class="bank-card__iban mb-4 font-mono leading-snug whitespace-nowrap select-all sm:mb-6">{{ implode(' ', str_split($iban, 4)) }}</dd>
                            </dl>
                            <dl class="mb-2 grid grid-cols-3 items-end gap-x-4">
                                @if (filled($account['account_holder'] ?? null))
                                    <div class="col-span-2 min-w-0">
                                        <dt class="text-xs text-white/85 uppercase">Hesap adı</dt>
                                        <dd class="mt-1 text-sm font-semibold break-words sm:text-base">{{ $account['account_holder'] }}</dd>
                                    </div>
                                @endif
                                <div class="col-start-3 min-w-0 text-right">
                                    <dt class="text-xs text-white/85 uppercase">Banka</dt>
                                    <dd class="mt-1 text-sm font-semibold break-words sm:text-base">{{ $account['bank_name'] }}@if (filled($account['branch'] ?? null)) · {{ $account['branch'] }}@endif</dd>
                                </div>
                            </dl>

                            <div class="mt-auto flex flex-wrap items-center gap-x-3 gap-y-2">
                                <button type="button" x-bind="trigger" class="inline-flex min-h-11 items-center gap-2 rounded-full bg-white/20 px-3 text-sm font-semibold text-white transition-colors hover:bg-gold-light hover:text-navy-deep">
                                    <x-icon name="copy" class="size-4" /> IBAN’ı kopyala
                                </button>
                                <p role="status" aria-live="polite" class="text-sm font-semibold text-white" x-bind="status"></p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-page-shell>
