{{--
    Fixed page, template "documents" (skeleton; the design comes after F1).
    Data: $page, $body (cleaned HTML), $breadcrumbs (Ana Sayfa first, the page last), $sectionNav, $documents (list of {title, year, category, url, type, size}).
--}}
<x-layouts::site :title="$page->seoTitle()" :description="$page->seoDescription()">
    <x-page-header :title="$page->title" :breadcrumbs="array_slice($breadcrumbs, 1)" />

    <x-container class="py-10">
        <x-rich-text :html="$body" />

        @if ($documents !== [])
            <ul class="mt-10 divide-y divide-line border-y border-line">
                @foreach ($documents as $document)
                    <li class="py-4">
                        <a href="{{ $document['url'] }}" class="font-semibold text-navy underline">{{ $document['title'] }}</a>
                        <span class="text-ink-muted">
                            {{ collect([$document['year'], $document['type'], $document['size']])->filter()->implode(' · ') }}
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif

        @include('pages.page.partials.section-nav')
    </x-container>
</x-layouts::site>
