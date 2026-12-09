{{--
    Fixed page, template "founders": the founders, and the former chairs of the board "yonetim-kurulu".
    Data: $page, $body (cleaned HTML), $breadcrumbs, $sectionNav, $founders and $formerChairs (lists of name, role, termStart, termEnd,
    photoUrl, photoSrcset, photoAlt, person).
    Two parts: the founders on the white page, the former chairs on a sand panel with their years of office under the name.
--}}
@php
    // $hasBody comes from PageData (false for an empty body or the seeder's stand-in text): no body box then.
    $hasBody = $hasBody ?? filled(trim(strip_tags($body)));
    $years = fn (array $chair): ?string => ($chair['termStart'] ?? null) ? $chair['termStart'].' – '.($chair['termEnd'] ?? 'günümüz') : ($chair['role'] ?? null);
@endphp
<x-page-shell :page="$page" :breadcrumbs="$breadcrumbs" :section-nav="$sectionNav">
    @if ($hasBody)
        <div class="rounded-xl bg-white p-6 shadow-card ring-1 ring-line-cool md:p-10">
            <x-rich-text :html="$body" :lead="true" />
        </div>
    @endif

    @if ($founders === [] && $formerChairs === [])
        <div @class(['mt-8' => $hasBody])>
            @include('pages.page.partials.empty', ['message' => 'Kurucularımız ve önceki dönem başkanlarımız bu sayfada yayınlanacak.', 'linkUrl' => '/hakkimizda/tarihcemiz', 'linkLabel' => 'Tarihçemizi okuyun'])
        </div>
    @endif

    @if ($founders !== [])
        <section aria-labelledby="kurucular" @class(['mt-10 md:mt-14' => $hasBody])>
            <h2 id="kurucular" class="font-serif text-2xl text-navy">Kurucularımız</h2>
            <x-grid cols="3" mobile="2" class="mt-8">
                @foreach ($founders as $founder)
                    <li>
                        <x-person-card :name="$founder['name']" :role="$founder['role']" :photo-src="$founder['photoUrl']" :photo-srcset="$founder['photoSrcset']" :photo-alt="$founder['photoAlt']"
                            :biography="$founder['biography']" :biography-id="'kurucu-ozgecmis-'.$loop->index" />
                    </li>
                @endforeach
            </x-grid>
        </section>
    @endif

    @if ($formerChairs !== [])
        <section aria-labelledby="onceki-baskanlar" @class(['rounded-xl bg-sand p-6 md:p-10', 'mt-10 md:mt-14' => $hasBody || $founders !== []])>
            <h2 id="onceki-baskanlar" class="font-serif text-2xl text-navy">Önceki Dönem Başkanlarımız</h2>
            <x-grid cols="3" mobile="2" class="mt-8">
                @foreach ($formerChairs as $chair)
                    <li>
                        <x-person-card :name="$chair['name']" :role="$years($chair)" :photo-src="$chair['photoUrl']" :photo-srcset="$chair['photoSrcset']" :photo-alt="$chair['photoAlt']"
                            :biography="$chair['biography']" :biography-id="'onceki-baskan-ozgecmis-'.$loop->index" />
                    </li>
                @endforeach
            </x-grid>
        </section>
    @endif
</x-page-shell>
