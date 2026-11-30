{{--
    The header strip of an inner page: breadcrumb, the page's one H1 (3xl serif) and a one-line lead, on a white strip with a
    line below. No picture, no tall block: content plus 32 px above and below.

    title        the page title; the one H1 of the page.
    lead         optional one-line description.
    breadcrumbs  list of array{label, url} after "Ana Sayfa", ending with the page itself (its url is ignored). Empty: no trail.
    level        heading level of the title, default 1. Only a page that already has its own H1 (the component showcase)
                 passes a lower one, so a page never has two.
--}}
@props(['title', 'lead' => null, 'breadcrumbs' => [], 'level' => 1])

@php
    $heading = 'h'.min(6, max(1, (int) $level));
    $trail = $breadcrumbs instanceof \Illuminate\Support\Collection ? $breadcrumbs->all() : (array) $breadcrumbs;
    $trail = $trail === [] ? [] : [['label' => 'Ana Sayfa', 'url' => '/'], ...array_values($trail)];
@endphp

<header {{ $attributes->class(['border-b border-line bg-white py-8']) }}>
    <x-container>
        <x-breadcrumb :items="$trail" />

        <{{ $heading }} @class(['text-3xl tracking-tight break-words text-navy', 'mt-3' => $trail !== []])>{{ $title }}</{{ $heading }}>

        @if (filled($lead))
            <p data-page-lead class="mt-2 max-w-3xl text-lg text-ink-muted">{{ $lead }}</p>
        @endif
    </x-container>
</header>
