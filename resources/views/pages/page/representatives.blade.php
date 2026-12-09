{{--
    Fixed page, template "representatives": the representatives by province or country.
    Data: $page, $body (cleaned HTML), $breadcrumbs, $sectionNav, $representatives (list of {location, items[name, role, phone, email, photoUrl,
    photoSrcset, photoAlt, person]}).
    One card per place (two columns on a wide screen), the place as its heading, every person a row: round portrait (initials without a photo),
    name, role, then the phone and e-mail as links (44 px high, so they can be tapped).
--}}
@php // $hasBody comes from PageData (false for an empty body or the seeder's stand-in text): no body box then.
    $hasBody = $hasBody ?? filled(trim(strip_tags($body))); @endphp
<x-page-shell :page="$page" :breadcrumbs="$breadcrumbs" :section-nav="$sectionNav">
    @if ($hasBody)
        <div class="rounded-xl bg-white p-6 shadow-card ring-1 ring-line-cool md:p-10">
            <x-rich-text :html="$body" :lead="true" />
        </div>
    @endif

    @if ($representatives === [])
        <div @class(['mt-8' => $hasBody])>
            @include('pages.page.partials.empty', ['message' => 'Temsilcilerimiz bu sayfada yayınlanacak.', 'linkUrl' => '/iletisim', 'linkLabel' => 'Bize ulaşın'])
        </div>
    @else
        <ul role="list" @class(['grid items-start gap-6 xl:grid-cols-2', 'mt-8 md:mt-10' => $hasBody])>
            @foreach ($representatives as $group)
                <li class="min-w-0">
                    <section aria-labelledby="yer-{{ $loop->index }}" class="rounded-xl border-t-4 border-gold bg-white p-5 shadow-card ring-1 ring-line-cool md:p-6">
                        <h2 id="yer-{{ $loop->index }}" class="font-serif text-xl break-words text-navy md:text-2xl">{{ $group['location'] }}</h2>

                        <ul role="list" class="mt-4 divide-y divide-line-cool">
                            @foreach ($group['items'] as $item)
                                <li class="flex gap-4 py-4 first:pt-0 last:pb-0">
                                    @if (filled($item['photoUrl']))
                                        <div class="size-14 shrink-0 overflow-hidden rounded-full bg-sky ring-2 ring-line-cool">
                                            <x-image :src="$item['photoUrl']" :srcset="$item['photoSrcset']" sizes="3.5rem" :alt="$item['photoAlt']" :redundant-with="$item['name']" class="size-full object-cover object-top" />
                                        </div>
                                    @else
                                        <div aria-hidden="true" data-initials class="flex size-14 shrink-0 items-center justify-center rounded-full bg-sky font-serif text-lg font-semibold text-navy"><x-initials :name="$item['name']" /></div>
                                    @endif

                                    <div class="min-w-0">
                                        <x-person-biography :id="'temsilci-ozgecmis-'.$loop->parent->index.'-'.$loop->index" :name="$item['name']" :biography="$item['biography']"
                                            class="font-serif text-lg font-semibold break-words text-navy" />
                                        @if (filled($item['role']))
                                            <p class="text-base break-words text-ink-muted">{{ $item['role'] }}</p>
                                        @endif
                                        @if ($item['phone'])
                                            <p><a href="tel:{{ preg_replace('/[^\d+]/', '', $item['phone']) }}" class="inline-flex min-h-11 items-center text-base font-semibold text-navy underline decoration-gold decoration-2 underline-offset-4 transition-colors duration-200 hover:text-gold-deep">{{ $item['phone'] }}</a></p>
                                        @endif
                                        @if ($item['email'])
                                            <p><a href="mailto:{{ $item['email'] }}" class="inline-flex min-h-11 items-center text-base font-semibold break-all text-navy underline decoration-gold decoration-2 underline-offset-4 transition-colors duration-200 hover:text-gold-deep">{{ $item['email'] }}</a></p>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                </li>
            @endforeach
        </ul>
    @endif
</x-page-shell>
