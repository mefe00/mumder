{{--
    The frame of a fixed page (pages/page/*): site layout, header band and, under it, the content column beside the section menu.
    Written once because every template of a fixed page has the same frame; only what is inside the column differs.

    page         the Page model (title, tab title, description).
    breadcrumbs  PageData's breadcrumbs (Ana Sayfa first, the page last).
    section-nav  PageData's sectionNav; with more than one entry the menu stands left (from 1024 px) and the content takes 9 of 12
                 columns; without it the content takes the whole width.
    The section name over the title is the page's top-level ancestor (the second breadcrumb) when the page is not itself a top-level one.
    The slot is the content; it must not hold an h1 (the header band has the page's only one).
--}}
@props(['page', 'breadcrumbs' => [], 'sectionNav' => []])

@php
    $hasNav = count($sectionNav) > 1;
    $section = count($breadcrumbs) > 2 ? $breadcrumbs[1]['label'] : null;
@endphp

<x-layouts::site :title="$page->seoTitle()" :description="$page->seoDescription()"
    :image="$page->ogImageUrl()" :breadcrumbs="$breadcrumbs" :noindex="request()->routeIs('preview', 'visual-editor.preview')">
    @php
        ob_start();
    @endphp
    <x-page-header :title="$page->title" :eyebrow="$section" :breadcrumbs="array_slice($breadcrumbs, 1)" />
    @php
        $visualContents['heading'] = (string) ob_get_clean();
    @endphp

    @php
        ob_start();
    @endphp
    <x-container @class(['pt-10 pb-16 md:pt-14 md:pb-24', 'lg:grid lg:grid-cols-12 lg:gap-x-10 xl:gap-x-14' => $hasNav])>
        @if ($hasNav)
            <x-section-nav :items="$sectionNav" :title="$section" class="mb-8 lg:col-span-3 lg:mb-0" />
        @endif

        <div @class(['min-w-0', 'lg:col-span-9' => $hasNav])>
            {{ $slot }}
        </div>
    </x-container>
    @php
        $visualContents['body'] = (string) ob_get_clean();
    @endphp

    <x-visual.canvas :target="\App\Support\VisualSections::keyFor($page)" :contents="$visualContents" :page-title="$page->title" />
</x-layouts::site>
