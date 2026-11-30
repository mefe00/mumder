{{--
    Fixed page, template "documents": downloadable documents (Tüzük ve Raporlar, Logo ve Basın Kiti).
    Data: $page, $body (cleaned HTML), $breadcrumbs, $sectionNav, $documents (list of {title, year, category, url, type, size}, newest year first).
    Grouped by category (a heading for each when there is more than one). A row: the file type on a navy tile, the title, year and size,
    and the "İndir" button, named with the document's title for a screen reader. No documents: an empty state with a link.
--}}
@php
    // $hasBody comes from PageData (false for an empty body or the seeder's stand-in text): no body box then.
    $hasBody = $hasBody ?? filled(trim(strip_tags($body)));
    $groups = collect($documents)->groupBy('category');
    // The category is the h2 of its list; with one category (no heading) the documents are the h2s themselves.
    $itemHeading = $groups->count() > 1 ? 'h3' : 'h2';
@endphp
<x-page-shell :page="$page" :breadcrumbs="$breadcrumbs" :section-nav="$sectionNav">
    @if ($hasBody)
        <div class="rounded-xl bg-white p-6 shadow-card ring-1 ring-line-cool md:p-10">
            <x-rich-text :html="$body" :lead="true" />
        </div>
    @endif

    @if ($documents === [])
        <div @class(['mt-8' => $hasBody])>
            @include('pages.page.partials.empty', ['message' => 'Bu bölümde henüz yayınlanmış belge yok. Belge talepleriniz için bize yazabilirsiniz.', 'linkUrl' => '/iletisim', 'linkLabel' => 'İletişim'])
        </div>
    @else
        <div @class(['mt-8 md:mt-10' => $hasBody, 'space-y-12' => true])>
            @foreach ($groups as $category => $items)
                <section @if ($groups->count() > 1) aria-labelledby="kategori-{{ $loop->index }}" @endif>
                    @if ($groups->count() > 1)
                        <span aria-hidden="true" class="title-bar"></span>
                        <h2 id="kategori-{{ $loop->index }}" class="mt-3 font-serif text-2xl text-navy">{{ $category }}</h2>
                    @endif

                    <ul role="list" @class(['space-y-4', 'mt-6' => $groups->count() > 1])>
                        @foreach ($items as $document)
                            <li data-document class="flex flex-col gap-4 rounded-lg bg-white p-4 shadow-card ring-1 ring-line-cool lift sm:flex-row sm:items-center sm:gap-5 sm:p-5">
                                <span aria-hidden="true" class="flex size-16 shrink-0 items-center justify-center rounded-md bg-navy text-base font-semibold text-gold-light">{{ $document['type'] ?? 'Dosya' }}</span>

                                <div class="min-w-0 flex-1">
                                    <{{ $itemHeading }} class="font-serif text-lg font-semibold break-words text-navy md:text-xl">{{ $document['title'] }}</{{ $itemHeading }}>
                                    <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-base text-ink-muted">
                                        @if ($document['year'])
                                            <span class="rounded-full bg-sand px-3 py-0.5 font-semibold text-ink">{{ $document['year'] }}</span>
                                        @endif
                                        @if ($document['size'])
                                            <span>{{ $document['size'] }}</span>
                                        @endif
                                    </p>
                                </div>

                                <x-button :href="$document['url']" variant="outline" class="w-full shrink-0 sm:w-auto" :aria-label="$document['title'].' indir'.($document['type'] ? ' ('.$document['type'].')' : '')">İndir</x-button>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    @endif
</x-page-shell>
