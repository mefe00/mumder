{{--
    The header band of an inner page: breadcrumb, a short gold bar, the page's one H1 (3xl serif) and a one-line lead. The band
    runs up under the floating header (the pill sits on it) and has rounded bottom corners (24 px). Short but not bare: content
    plus 40 px below, no picture.

    title        the page title; the one H1 of the page.
    lead         optional one-line description.
    breadcrumbs  list of array{label, url} after "Ana Sayfa", ending with the page itself (its url is ignored). Empty: no trail.
    tone         sky (default, a pale blue ground, navy text) or navy (the dark ground, white text, light gold bar).
    level        heading level of the title, default 1. Only a page that already has its own H1 (the component showcase)
                 passes a lower one, so a page never has two; such a band does not run up under the header.
--}}
@props(['title', 'lead' => null, 'breadcrumbs' => [], 'level' => 1, 'tone' => 'sky'])

@php
    $dark = match ($tone) {
        'sky' => false,
        'navy' => true,
        default => throw new \InvalidArgumentException("Unknown page header tone [{$tone}]."),
    };
    $heading = 'h'.min(6, max(1, (int) $level));
    $underHeader = (int) $level === 1;
    $trail = $breadcrumbs instanceof \Illuminate\Support\Collection ? $breadcrumbs->all() : (array) $breadcrumbs;
    $trail = $trail === [] ? [] : [['label' => 'Ana Sayfa', 'url' => '/'], ...array_values($trail)];
@endphp

<header {{ $attributes->class(['rounded-b-xl', '-mt-(--header-block) pt-(--header-block)' => $underHeader, 'bg-sky' => ! $dark, 'ground-deep text-white' => $dark]) }} @if ($dark) data-surface="dark" @endif>
    <x-container class="pt-6 pb-10 md:pt-8 md:pb-12">
        <x-breadcrumb :items="$trail" :tone="$dark ? 'dark' : 'light'" />

        <span aria-hidden="true" @class(['title-bar', 'mt-5' => $trail !== [], 'bg-gold-light!' => $dark])></span>
        <{{ $heading }} @class(['mt-4 text-3xl break-words', 'text-navy' => ! $dark, 'text-white' => $dark])>{{ $title }}</{{ $heading }}>

        @if (filled($lead))
            <p data-page-lead @class(['mt-3 max-w-3xl text-lg', 'text-ink-muted' => ! $dark, 'text-navy-line' => $dark])>{{ $lead }}</p>
        @endif
    </x-container>
</header>
