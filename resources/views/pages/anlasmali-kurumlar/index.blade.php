{{--
    Partner institutions (skeleton).

    $partners     list<array{name, category, benefit, url, logoUrl, logoSrcset, logoAlt, validUntil}>   not expired
    $breadcrumbs  list<array{label, url}>
--}}
<x-layouts::site title="Anlaşmalı Kurumlar" description="MÜMDER üyelerine avantaj sunan anlaşmalı kurumlar.">
    <x-page-header title="Anlaşmalı Kurumlar" :breadcrumbs="$breadcrumbs" />

    <x-section tone="white">
        <x-container>
            @if ($partners === [])
                <p class="text-ink-muted">Henüz anlaşmalı kurum yok.</p>
            @else
                <x-grid cols="3">
                    @foreach ($partners as $partner)
                        <li>
                            <article class="flex h-full flex-col rounded-md border border-line p-5">
                                @if (filled($partner['logoUrl']))
                                    <x-image :src="$partner['logoUrl']" :srcset="$partner['logoSrcset']" :alt="$partner['logoAlt']" :redundant-with="$partner['name']" class="h-24 w-full object-contain" />
                                @endif
                                <h2 class="mt-3 font-serif text-xl font-semibold text-navy">{{ $partner['name'] }}</h2>
                                @if ($partner['category'] !== null)
                                    <p class="text-sm text-ink-muted">{{ $partner['category'] }}</p>
                                @endif
                                @if ($partner['benefit'] !== null)
                                    <p class="mt-2">{{ $partner['benefit'] }}</p>
                                @endif
                                @if ($partner['url'] !== null)
                                    <p class="mt-3"><x-button variant="text" :href="$partner['url']" target="_blank" rel="noopener noreferrer">Web sitesi</x-button></p>
                                @endif
                            </article>
                        </li>
                    @endforeach
                </x-grid>
            @endif
        </x-container>
    </x-section>
</x-layouts::site>
