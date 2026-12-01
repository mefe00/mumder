{{--
    Fixed page, template "faq": frequently asked questions (Burs: Sıkça Sorulan Sorular).
    Data: $page, $body (cleaned HTML), $breadcrumbs, $sectionNav, $faqs (list of {question, answer: cleaned HTML}).
    An accordion of native <details>: it opens with Enter and Space, announces itself and needs no script. The question is the summary,
    a chevron turns when it is open (reduced motion: no turn). The page ends with a call to ask the association itself.
--}}
@php // $hasBody comes from PageData (false for an empty body or the seeder's stand-in text): no body box then.
    $hasBody = $hasBody ?? filled(trim(strip_tags($body))); @endphp
<x-page-shell :page="$page" :breadcrumbs="$breadcrumbs" :section-nav="$sectionNav">
    @if ($hasBody)
        <div class="rounded-xl bg-white p-6 shadow-card ring-1 ring-line-cool md:p-10">
            <x-rich-text :html="$body" :lead="true" />
        </div>
    @endif

    @if ($faqs === [])
        <div @class(['mt-8' => $hasBody])>
            @include('pages.page.partials.empty', ['message' => 'Sıkça sorulan sorular bu sayfada yayınlanacak. Sorunuz için bize yazabilirsiniz.', 'linkUrl' => '/iletisim', 'linkLabel' => 'İletişim'])
        </div>
    @else
        <div data-faq @class(['space-y-3', 'mt-8 md:mt-10' => $hasBody])>
            @foreach ($faqs as $faq)
                <details class="group rounded-lg bg-white shadow-card ring-1 ring-line-cool transition-shadow duration-200 open:ring-2 open:ring-navy">
                    <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 rounded-lg px-5 py-4 marker:content-none hover:bg-sky group-open:rounded-b-none md:px-6 [&::-webkit-details-marker]:hidden">
                        <span class="font-serif text-lg font-semibold text-navy md:text-xl">{{ $faq['question'] }}</span>
                        <x-icon name="chevron-down" class="size-6 shrink-0 text-navy transition-transform duration-200 group-open:rotate-180" />
                    </summary>
                    <div class="border-t border-line-cool px-5 py-5 md:px-6 md:py-6">
                        <div class="rich-text">{!! $faq['answer'] !!}</div>
                    </div>
                </details>
            @endforeach
        </div>

        <aside aria-labelledby="soru-var" class="mt-12 flex flex-col gap-5 rounded-xl bg-navy p-6 text-white md:flex-row md:items-center md:justify-between md:p-8" data-surface="dark">
            <div>
                <span aria-hidden="true" class="title-bar bg-gold-light!"></span>
                <h2 id="soru-var" class="mt-3 font-serif text-xl text-white">Sorunuza yanıt bulamadınız mı?</h2>
                <p class="mt-1 text-base text-navy-line">Bize yazın, dernek olarak size dönelim.</p>
            </div>
            <x-button href="/iletisim" variant="gold" class="shrink-0">İletişime geçin</x-button>
        </aside>
    @endif
</x-page-shell>
