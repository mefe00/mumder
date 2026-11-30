{{--
    Fixed page, template "founders" (skeleton; the design comes after F1).
    Data: $page, $body (cleaned HTML), $breadcrumbs (Ana Sayfa first, the page last), $sectionNav, $founders and $formerChairs (lists of name, role, termStart, termEnd, photoUrl, photoSrcset, photoAlt, person).
--}}
<x-layouts::site :title="$page->seoTitle()" :description="$page->seoDescription()">
    <x-page-header :title="$page->title" :breadcrumbs="array_slice($breadcrumbs, 1)" />

    <x-container class="py-10">
        <x-rich-text :html="$body" />

        @if ($founders !== [])
            <section aria-labelledby="kurucular" class="mt-10">
                <h2 id="kurucular" class="font-serif text-2xl text-navy">Kurucularımız</h2>
                <x-grid cols="4" mobile="2" class="mt-6">
                    @foreach ($founders as $founder)
                        <li>
                            <x-person-card :name="$founder['name']" :role="$founder['role']" :photo-src="$founder['photoUrl']" :photo-srcset="$founder['photoSrcset']" :photo-alt="$founder['photoAlt']" />
                        </li>
                    @endforeach
                </x-grid>
            </section>
        @endif

        @if ($formerChairs !== [])
            <section aria-labelledby="onceki-baskanlar" class="mt-10">
                <h2 id="onceki-baskanlar" class="font-serif text-2xl text-navy">Önceki Dönem Başkanlarımız</h2>
                <x-grid cols="4" mobile="2" class="mt-6">
                    @foreach ($formerChairs as $chair)
                        <li>
                            <x-person-card :name="$chair['name']" :role="collect([$chair['termStart'], $chair['termEnd']])->filter()->implode(' - ')" :photo-src="$chair['photoUrl']" :photo-srcset="$chair['photoSrcset']" :photo-alt="$chair['photoAlt']" />
                        </li>
                    @endforeach
                </x-grid>
            </section>
        @endif

        @include('pages.page.partials.section-nav')
    </x-container>
</x-layouts::site>
