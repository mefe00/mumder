{{--
    The header band of a detail page (a news item, an event, a project, a story): a dark band under the floating header with the
    breadcrumb, a meta row (badge and date), the gold bar, the page's one H1 as a big serif title and an optional lead.
    The list pages keep <x-page-header>; this is its richer, dark counterpart (that one has no place for a meta row).
    Rounded bottom corners (24 px); the next section is a sheet that slides over them.

    title        the page title: the one H1.
    breadcrumbs  list of array{label, url} after "Ana Sayfa", ending with the page itself (as <x-page-header>).
    lead         optional sentence under the title.
    meta slot    optional: <x-content.badge> and <time> elements, printed in a row above the title.
--}}
@props(['title', 'breadcrumbs' => [], 'lead' => null, 'meta' => null])

@php
    $trail = $breadcrumbs instanceof \Illuminate\Support\Collection ? $breadcrumbs->all() : (array) $breadcrumbs;
    $trail = $trail === [] ? [] : [['label' => 'Ana Sayfa', 'url' => '/'], ...array_values($trail)];
@endphp

<header {{ $attributes->class('-mt-(--header-block) ground-deep rounded-b-xl pt-(--header-block) text-white') }} data-surface="dark" data-detail-header>
    <x-container class="pt-6 pb-14 md:pt-8 md:pb-20">
        <x-breadcrumb :items="$trail" tone="dark" />

        @if ($meta !== null && trim((string) $meta) !== '')
            <div class="mt-8 flex flex-wrap items-center gap-x-4 gap-y-2 text-base text-navy-line md:mt-10">{{ $meta }}</div>
        @endif

        <span aria-hidden="true" class="title-bar mt-6 bg-gold-light!"></span>
        <h1 class="mt-4 max-w-4xl break-words font-serif text-3xl text-white">{{ $title }}</h1>

        @if (filled($lead))
            <p class="mt-4 max-w-3xl text-lg text-navy-line">{{ $lead }}</p>
        @endif
    </x-container>
</header>
