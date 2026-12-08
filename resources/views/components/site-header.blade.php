{{--
    The site header: a floating white pill (direction C's layout in direction D's colours, SPEC §5). Inset from the edges, up to 1440 px wide,
    rounded, shadowed and sticky: it stays on screen while the page scrolls, and its shadow deepens once the page has moved
    (resources/js/components/site-header-scroll.js, only a data-scrolled flip). One row, 64 px high on mobile and 80 px from
    1024 px. Built from the header menu tree (SiteMenu::tree(MenuLocation::Header)).

    Desktop (1024 px and up): logo, the top-level items, then the button items on the right (outline: Üye Ol, gold: Destek Ol).
    An item whose children have children opens the mega menu (<x-nav.mega-menu>), an item with plain children a dropdown
    (<x-nav.dropdown>), any other item is a link. Below 1024 px: logo, "Menü" and a small gold button; the menu opens as a
    full-screen drawer (<x-nav.mobile-menu>).

    Fitting 320 and 360 px (logo, "Menü", "Destek Ol" in one row, no sideways scroll): smaller gap and padding below 640 px, and "Menü" is icon-only below 416 px.
    Fitting 1024 px: the step below base (15 px) up to 1280 px, base (16 px) from there, 8 px padding on items and 16 px on the buttons up to 1280 px, 16 and 24 px from there; the logo is smaller up to 1280 px.

    menu          Collection<MenuNode>, the header tree.
    current-path  path of the current request (request()->path()); the item it points to gets aria-current="page".
    An item without an address is printed as a <span>, never as a link with an empty href.
--}}
@props(['menu', 'currentPath' => null])

@php
    $buttons = $menu->filter(fn ($node) => $node->isButton)->values();
    $links = $menu->reject(fn ($node) => $node->isButton)->values();
    $primary = $buttons->first(fn ($node) => $node->buttonStyle === \App\Enums\ButtonStyle::Solid);
@endphp

<header x-data="siteHeaderScroll" x-bind="root" data-scrolled="false" class="sticky top-3 z-40 mx-auto mt-3 w-full max-w-wide px-4 md:px-6">
    <div class="site-header-bar relative flex h-(--header-h) items-center justify-between gap-2 rounded-full bg-white pr-2 pl-4 shadow-header max-2xs:pl-2 sm:gap-4 md:pl-7 lg:gap-1 lg:pr-3 lg:pl-5 xl:gap-4 xl:pl-7">
        <x-logo tone="dark" size="lg" class="min-w-0 lg:shrink-0" />

        <nav aria-label="Ana menü" class="hidden h-full min-w-0 lg:block">
            <ul class="flex h-full items-stretch gap-0.5 xl:gap-1">
                @foreach ($links as $node)
                    @php
                        $panelId = 'ust-menu-panel-'.$loop->iteration;
                        $isMega = $node->children->contains(fn ($child) => $child->children->isNotEmpty());
                        $current = $currentPath !== null && $node->isCurrent($currentPath);
                        $tag = $node->url ? 'a' : 'span';
                    @endphp

                    @if ($node->children->isEmpty())
                        <li class="flex items-center">
                            <{{ $tag }}
                                @if ($node->url) href="{{ $node->url }}" @endif
                                @if ($current) aria-current="page" @endif
                                @class([
                                    'inline-flex min-h-11 items-center rounded-full px-2 text-sm font-semibold whitespace-nowrap transition-colors duration-200 xl:px-4 xl:text-menu',
                                    'hover:bg-sky hover:text-navy' => $node->url,
                                    'bg-sky text-navy underline decoration-gold decoration-2 underline-offset-8' => $current,
                                    'text-ink' => ! $current,
                                ])
                            >{{ $node->label }}</{{ $tag }}>
                        </li>
                    @elseif ($isMega)
                        <x-nav.mega-menu :node="$node" :panel-id="$panelId" :current-path="$currentPath" />
                    @else
                        <x-nav.dropdown :node="$node" :panel-id="$panelId" :current-path="$currentPath" />
                    @endif
                @endforeach
            </ul>
        </nav>

        <div data-header-buttons class="hidden shrink-0 items-center gap-2 lg:flex">
            @foreach ($buttons as $node)
                <x-button
                    size="sm"
                    :variant="$node->buttonStyle === \App\Enums\ButtonStyle::Solid ? 'gold' : 'outline'"
                    :href="$node->url"
                    :as="$node->url ? null : 'span'"
                    class="xl:px-6"
                >{{ $node->label }}</x-button>
            @endforeach
        </div>

        <div data-mobile-bar class="flex shrink-0 items-center gap-2 lg:hidden">
            <x-nav.mobile-menu :links="$links" :buttons="$buttons" :current-path="$currentPath" />

            @if ($primary)
                <x-button size="sm" variant="gold" :href="$primary->url" :as="$primary->url ? null : 'span'" class="max-sm:px-3">{{ $primary->label }}</x-button>
            @endif
        </div>
    </div>
</header>
