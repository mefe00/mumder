{{--
    Fixed page, template "faq" (skeleton; the design comes after F1).
    Data: $page, $body (cleaned HTML), $breadcrumbs (Ana Sayfa first, the page last), $sectionNav, $faqs (list of {question, answer: cleaned HTML}).
--}}
<x-layouts::site :title="$page->seoTitle()" :description="$page->seoDescription()">
    <x-page-header :title="$page->title" :breadcrumbs="array_slice($breadcrumbs, 1)" />

    <x-container class="py-10">
        <x-rich-text :html="$body" />

        @if ($faqs !== [])
            <div class="mt-10 space-y-4">
                @foreach ($faqs as $faq)
                    <details class="rounded-md border border-line p-4">
                        <summary class="cursor-pointer font-semibold text-ink">{{ $faq['question'] }}</summary>
                        <div class="rich-text mt-3">{!! $faq['answer'] !!}</div>
                    </details>
                @endforeach
            </div>
        @endif

        @include('pages.page.partials.section-nav')
    </x-container>
</x-layouts::site>
