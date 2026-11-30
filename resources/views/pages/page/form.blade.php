{{--
    Fixed page, template "form" (skeleton; the design comes after F1).
    Data: $page, $body (cleaned HTML), $breadcrumbs (Ana Sayfa first, the page last), $sectionNav, $formType (?PageFormType), $bankAccounts (donation pages only; list of {bank_name, branch, account_holder, iban, currency}). The form comes in F6.
--}}
<x-layouts::site :title="$page->seoTitle()" :description="$page->seoDescription()">
    <x-page-header :title="$page->title" :breadcrumbs="array_slice($breadcrumbs, 1)" />

    <x-container class="py-10">
        <x-rich-text :html="$body" />

        @if ($bankAccounts !== [])
            <section aria-labelledby="banka-hesaplari" class="mt-10">
                <h2 id="banka-hesaplari" class="font-serif text-2xl text-navy">Banka Hesaplarımız</h2>
                <ul class="mt-4 space-y-4">
                    @foreach ($bankAccounts as $account)
                        <li>
                            <p class="font-semibold text-ink">{{ $account['bank_name'] }}@if (filled($account['branch'] ?? null)) · {{ $account['branch'] }}@endif</p>
                            <p class="text-ink-muted">{{ $account['account_holder'] }}</p>
                            <p class="font-mono text-ink">{{ $account['iban'] }} ({{ $account['currency'] }})</p>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @include('pages.page.partials.section-nav')
    </x-container>
</x-layouts::site>
