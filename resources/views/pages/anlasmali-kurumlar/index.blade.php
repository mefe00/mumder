{{--
    Partner institutions: logo cards grouped by category (a heading on the left, the cards on the right from 1024 px). A card has the
    logo in a white frame (shown whole, never cropped), the name, the benefit in a sky box and, with an address, one link around the
    whole card that opens the institution's site in a new tab. Without a logo the name stands in the frame.

    $partners     list<array{name, category, benefit, url, logoUrl, logoSrcset, logoAlt, validUntil}>   not expired
    $breadcrumbs  list<array{label, url}>
--}}
@php
    // Groups in the order of the first partner of each category; the ones without a category come last.
    $groups = collect($partners)->groupBy(fn (array $partner): string => $partner['category'] ?? '');
    $uncategorized = $groups->pull('');
    $grouped = $groups->count() > 0;

    if ($uncategorized !== null && $uncategorized->isNotEmpty()) {
        $groups->put($grouped ? 'Diğer kurumlar' : '', $uncategorized);
    }
@endphp
<x-layouts::site title="Anlaşmalı Kurumlar" description="MÜMDER üyelerine avantaj sunan anlaşmalı kurumlar.">
    <x-page-header title="Anlaşmalı Kurumlar" lead="MÜMDER üyelerine avantaj sağlayan kurumlar." :breadcrumbs="$breadcrumbs" />

    <x-section tone="white" :sheet="true" labelledby="kurum-listesi">
        <x-container>
            <h2 id="kurum-listesi" class="sr-only">Kurumlar</h2>

            @if ($partners === [])
                <x-content.empty-state title="Anlaşmalı kurum listesi hazırlanıyor" text="Üyelerimize avantaj sunan kurumlar belli olunca burada yer alacak.">
                    <x-button href="/uye-ol">Üye Ol</x-button>
                </x-content.empty-state>
            @else
                <div class="space-y-10 md:space-y-14">
                    @foreach ($groups as $category => $items)
                        <section @if ($category !== '') aria-labelledby="kategori-{{ $loop->index }}" @endif class="grid gap-6 lg:grid-cols-12 lg:gap-10">
                            @if ($category !== '')
                                <div class="lg:col-span-3">
                                    <span aria-hidden="true" class="title-bar"></span>
                                    <h2 id="kategori-{{ $loop->index }}" class="mt-4 font-serif text-2xl text-navy">{{ $category }}</h2>
                                </div>
                            @endif

                            <ul role="list" @class(['grid items-stretch gap-4 sm:grid-cols-2 lg:gap-6', 'lg:col-span-9' => $category !== '', 'lg:col-span-12 lg:grid-cols-3' => $category === ''])>
                                @foreach ($items as $partner)
                                    @php
                                        $linked = filled($partner['url']);
                                    @endphp
                                    <li class="flex min-w-0">
                                        <article data-partner @class(['group relative flex w-full flex-col rounded-lg bg-white p-5 shadow-card ring-1 ring-line-cool', 'lift' => $linked])>
                                            <div class="flex h-28 items-center justify-center rounded-md bg-paper p-4">
                                                @if (filled($partner['logoUrl']))
                                                    <x-image :src="$partner['logoUrl']" :srcset="$partner['logoSrcset']" sizes="16rem" :alt="$partner['logoAlt']" :redundant-with="$partner['name']" class="max-h-full max-w-full object-contain" />
                                                @else
                                                    <span aria-hidden="true" class="text-center font-serif text-xl font-semibold text-navy">{{ $partner['name'] }}</span>
                                                @endif
                                            </div>

                                            <{{ $category === '' ? 'h2' : 'h3' }} class="mt-4 font-serif text-xl font-semibold break-words text-navy">
                                                @if ($linked)
                                                    <a href="{{ $partner['url'] }}" target="_blank" rel="noopener noreferrer" class="stretch underline decoration-transparent decoration-2 underline-offset-4 transition-colors duration-200 group-hover:decoration-current">{{ $partner['name'] }}<span class="sr-only"> (web sitesi, yeni sekmede açılır)</span></a>
                                                @else
                                                    {{ $partner['name'] }}
                                                @endif
                                            </{{ $category === '' ? 'h2' : 'h3' }}>

                                            @if ($partner['benefit'] !== null)
                                                <div class="mt-3 rounded-md bg-sky px-4 py-3">
                                                    <p class="text-sm font-semibold text-gold-deep">Üyelere avantaj</p>
                                                    <p class="mt-1 text-base text-ink">{{ $partner['benefit'] }}</p>
                                                </div>
                                            @endif

                                            @if ($linked)
                                                <p aria-hidden="true" class="mt-auto inline-flex items-center gap-2 pt-4 text-base font-semibold text-navy group-hover:text-gold-deep">
                                                    <span>Web sitesi</span>
                                                    <x-icon name="external" class="size-5" />
                                                </p>
                                            @endif
                                        </article>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>
            @endif
        </x-container>
    </x-section>
</x-layouts::site>
