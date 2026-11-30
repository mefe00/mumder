{{--
    The header band of an inner page: breadcrumb, the gold bar (with the section name beside it), the page's one H1 (3xl serif)
    and a one-line lead. The band runs up under the floating header (the pill sits on it) and has rounded bottom corners (24 px).
    Short but not bare: content plus 40 px below. On a wide screen two soft circles lean into its right corner (or a picture,
    when one is given); they are shapes, not ornaments that mean anything, and are hidden from assistive technology.

    title        the page title; the one H1 of the page.
    lead         optional one-line description.
    eyebrow      optional section name ("Hakkımızda"), printed beside the gold bar above the title.
    breadcrumbs  list of array{label, url} after "Ana Sayfa", ending with the page itself (its url is ignored). Empty: no trail.
    tone         sky (default, a pale blue ground, navy text) or navy (the dark ground, white text, light gold bar).
    image-src, image-srcset, image-alt
                 optional picture for the right side from 1024 px (a detail page's cover). The band stays short on a phone: no picture there.
                 The picture is shown whole, never cropped (a poster stays a poster).
    level        heading level of the title, default 1. Only a page that already has its own H1 (the component showcase)
                 passes a lower one, so a page never has two; such a band does not run up under the header.
--}}
@props(['title', 'lead' => null, 'eyebrow' => null, 'breadcrumbs' => [], 'level' => 1, 'tone' => 'sky', 'imageSrc' => null, 'imageSrcset' => null, 'imageAlt' => ''])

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
    $hasImage = filled($imageSrc);
@endphp

<header {{ $attributes->class(['relative overflow-hidden rounded-b-xl', '-mt-(--header-block) pt-(--header-block)' => $underHeader, 'bg-sky' => ! $dark, 'ground-deep text-white' => $dark]) }} @if ($dark) data-surface="dark" @endif>
    @unless ($hasImage)
        <div aria-hidden="true" data-header-shape class="pointer-events-none absolute -right-20 -bottom-40 hidden size-112 rounded-full lg:block {{ $dark ? 'bg-white/5' : 'bg-white/60' }}"></div>
        <div aria-hidden="true" data-header-shape class="pointer-events-none absolute right-48 -bottom-24 hidden size-48 rounded-full lg:block {{ $dark ? 'bg-gold/15' : 'bg-sand' }}"></div>
    @endunless

    <x-container class="relative pt-6 pb-10 md:pt-8 md:pb-12">
        <div @class(['lg:grid lg:grid-cols-12 lg:items-center lg:gap-12' => $hasImage])>
            <div @class(['min-w-0', 'lg:col-span-7' => $hasImage])>
                <x-breadcrumb :items="$trail" :tone="$dark ? 'dark' : 'light'" />

                <div @class(['flex items-center gap-3', 'mt-5' => $trail !== []])>
                    <span aria-hidden="true" @class(['title-bar', 'bg-gold-light!' => $dark])></span>
                    @if (filled($eyebrow))
                        <p data-page-eyebrow @class(['text-base font-semibold', 'text-gold-deep' => ! $dark, 'text-gold-light' => $dark])>{{ $eyebrow }}</p>
                    @endif
                </div>
                <{{ $heading }} @class(['mt-4 text-3xl break-words', 'text-navy' => ! $dark, 'text-white' => $dark])>{{ $title }}</{{ $heading }}>

                @if (filled($lead))
                    <p data-page-lead @class(['mt-3 max-w-3xl text-lg', 'text-ink-muted' => ! $dark, 'text-navy-line' => $dark])>{{ $lead }}</p>
                @endif
            </div>

            @if ($hasImage)
                <div class="media-frame mt-8 hidden aspect-16/10 rounded-xl shadow-lift lg:col-span-5 lg:mt-0 lg:block" data-header-image>
                    <x-image :src="$imageSrc" alt="" aria-hidden="true" data-media-blur class="media-blur" />
                    <x-image :src="$imageSrc" :srcset="$imageSrcset" sizes="(min-width: 64rem) 28rem, 100vw" :alt="$imageAlt ?? ''" :redundant-with="$title" :eager="true" class="media-main" />
                </div>
            @endif
        </div>
    </x-container>
</header>
