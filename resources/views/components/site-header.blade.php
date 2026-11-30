{{--
    The site header (direction B, "Akademik Sade", made bolder by Efe's directive of 2026-11-30): one row, 72 px on mobile and
    96 px from 1024 px, white with a 1 px line below. Big serif text logo (<x-logo size="lg">), menu in semibold 15 px
    (18 px from 1280 px), 48 px high buttons. Built from the header menu tree (SiteMenu::tree(MenuLocation::Header)).

    Desktop (1024 px and up): logo, the top-level items, then the button items on the right (outline: Üye Ol, solid:
    Destek Ol). An item whose children have children opens the mega menu (<x-nav.mega-menu>), an item with plain children
    a dropdown (<x-nav.dropdown>), any other item is a link. Below 1024 px: logo, "Menü" and a small solid button; the menu
    opens as a full-screen drawer (<x-nav.mobile-menu>).

    Fitting 320 and 360 px (logo, "Menü", "Destek Ol" in one row, no sideways scroll): smaller gap and padding below 640 px, and "Menü" is icon-only below 368 px.
    Fitting 1024 px: the step below base (15 px) up to 1280 px, base from there, 8 px padding on items and 16 px on the buttons up to 1280 px, 12 and 24 px from there.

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

<header class="relative z-40 border-b border-line bg-white">
    <x-container class="relative flex h-18 items-center justify-between gap-2 sm:gap-4 lg:h-24">
        <x-logo tone="dark" size="lg" class="shrink-0" />

        <nav aria-label="Ana menü" class="hidden h-full lg:block">
            <ul class="flex h-full items-stretch">
                @foreach ($links as $node)
                    @php
                        $panelId = 'ust-menu-panel-'.$loop->iteration;
                        $isMega = $node->children->contains(fn ($child) => $child->children->isNotEmpty());
                        $current = $currentPath !== null && $node->isCurrent($currentPath);
                        $tag = $node->url ? 'a' : 'span';
                    @endphp

                    @if ($node->children->isEmpty())
                        <li class="flex">
                            <{{ $tag }}
                                @if ($node->url) href="{{ $node->url }}" @endif
                                @if ($current) aria-current="page" @endif
                                @class([
                                    'inline-flex h-full items-center border-b-2 px-2 text-sm font-semibold whitespace-nowrap transition-colors duration-150 xl:px-3 xl:text-base',
                                    'hover:text-navy' => $node->url,
                                    'border-navy text-navy' => $current,
                                    'border-transparent text-ink' => ! $current,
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

        <div data-header-buttons class="hidden shrink-0 items-center gap-2 lg:flex xl:gap-3">
            @foreach ($buttons as $node)
                <x-button
                    size="md"
                    :variant="$node->buttonStyle === \App\Enums\ButtonStyle::Solid ? 'solid' : 'outline'"
                    :href="$node->url"
                    :as="$node->url ? null : 'span'"
                    class="max-xl:px-4!"
                >{{ $node->label }}</x-button>
            @endforeach
        </div>

        <div data-mobile-bar class="flex shrink-0 items-center gap-2 lg:hidden">
            <x-nav.mobile-menu :links="$links" :buttons="$buttons" :current-path="$currentPath" />

            @if ($primary)
                <x-button size="sm" variant="solid" :href="$primary->url" :as="$primary->url ? null : 'span'" class="max-sm:px-3">{{ $primary->label }}</x-button>
            @endif
        </div>
    </x-container>
</header>
