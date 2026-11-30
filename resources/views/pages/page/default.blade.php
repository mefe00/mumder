{{--
    Fixed page, template "default" (skeleton; the design comes after F1).
    Data: $page, $body (cleaned HTML), $breadcrumbs (Ana Sayfa first, the page last), $sectionNav.
--}}
<x-layouts::site :title="$page->seoTitle()" :description="$page->seoDescription()">
    <x-page-header :title="$page->title" :breadcrumbs="array_slice($breadcrumbs, 1)" />

    <x-container class="py-10">
        <x-rich-text :html="$body" />

        @include('pages.page.partials.section-nav')
    </x-container>
</x-layouts::site>
