{{--
    Mobile menu (below 1024 px): the "Menü" button and the full-screen drawer it opens. Behaviour is in
    resources/js/components/mobile-menu.js (Alpine.data('mobileMenu')): focus stays inside, the page behind does not
    scroll, Esc and "Kapat" close it and focus returns to "Menü".

    An accordion starts with "{label} sayfası" when the item has an address of its own that none of its children
    already points to, so the item's page stays reachable (the summary only opens the accordion).

    links         MenuNode list of the top-level items that are not buttons; those with children are accordions.
    buttons       MenuNode list of the button items (Üye Ol, Destek Ol); they sit at the bottom, 48 px high.
    current-path  path of the current request, or null; opens the accordion that holds it.
    id            id of the drawer (aria-controls of the button).

    Hidden without JavaScript (x-cloak); the desktop header does not depend on it.
--}}
@props(['links', 'buttons', 'currentPath' => null, 'id' => 'mobil-menu'])

<div x-data="mobileMenu">
    {{-- Below 368 px the word is visually hidden (still read out) so "Logo + Menü + Destek Ol" fits 320 and 360 px; the 44 px square stays. --}}
    <x-button variant="outline" size="sm" type="button" data-mobile-toggle x-ref="opener" x-bind="opener" aria-expanded="false" aria-controls="{{ $id }}" class="max-sm:px-3">
        <x-icon name="menu" />
        <span class="max-[26rem]:sr-only">Menü</span>
    </x-button>

    <div id="{{ $id }}" x-ref="drawer" x-bind="drawer" x-cloak role="dialog" aria-modal="true" aria-label="Menü" data-surface="light" class="fixed inset-0 z-50 overflow-y-auto overscroll-contain bg-paper">
        <x-container class="flex min-h-full flex-col">
            <div class="flex h-16 shrink-0 items-center justify-between gap-4">
                <x-logo tone="dark" />

                <x-button variant="outline" size="sm" type="button" data-mobile-close x-ref="close" x-bind="closer">
                    <x-icon name="close" />
                    Kapat
                </x-button>
            </div>

            <nav aria-label="Mobil menü" class="border-t-2 border-gold">
                <ul class="divide-y divide-line">
                    @foreach ($links as $node)
                        @php
                            $current = $currentPath !== null && $node->isCurrent($currentPath);
                            $tag = $node->url ? 'a' : 'span';
                            $ownLink = filled($node->url) && ! $node->children->contains(fn ($child) => $child->url === $node->url);
                        @endphp
                        <li>
                            @if ($node->children->isEmpty())
                                <{{ $tag }}
                                    @if ($node->url) href="{{ $node->url }}" @endif
                                    @if ($current) aria-current="page" @endif
                                    @class([
                                        'flex min-h-14 items-center font-serif text-lg font-semibold text-navy underline decoration-2 underline-offset-4',
                                        'decoration-gold' => $current,
                                        'decoration-transparent hover:decoration-gold' => ! $current,
                                    ])
                                >{{ $node->label }}</{{ $tag }}>
                            @else
                                <details class="group" @if ($currentPath !== null && $node->containsCurrent($currentPath)) open @endif>
                                    <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 font-serif text-lg font-semibold text-navy [&::-webkit-details-marker]:hidden">
                                        {{ $node->label }}
                                        <x-icon name="chevron-down" class="size-5 shrink-0 transition-transform duration-200 group-open:rotate-180" />
                                    </summary>

                                    <ul class="space-y-1 pb-4">
                                        @if ($ownLink)
                                            <li>
                                                <a
                                                    data-panel-link
                                                    href="{{ $node->url }}"
                                                    @if ($current) aria-current="page" @endif
                                                    @class([
                                                        'flex min-h-11 items-center gap-1 text-base font-semibold text-navy underline decoration-2 underline-offset-4',
                                                        'decoration-gold' => $current,
                                                        'decoration-transparent hover:decoration-gold' => ! $current,
                                                    ])
                                                >
                                                    {{ $node->label }} sayfası
                                                    <x-icon name="arrow-right" class="size-4" />
                                                </a>
                                            </li>
                                        @endif
                                        @foreach ($node->children as $child)
                                            @php
                                                $childCurrent = $currentPath !== null && $child->isCurrent($currentPath);
                                                $childTag = $child->url ? 'a' : 'span';
                                            @endphp
                                            <li>
                                                <{{ $childTag }}
                                                    @if ($child->url) href="{{ $child->url }}" @endif
                                                    @if ($childCurrent) aria-current="page" @endif
                                                    @class([
                                                        'flex min-h-11 items-center text-base font-semibold underline decoration-2 underline-offset-4',
                                                        'text-navy decoration-gold' => $childCurrent,
                                                        'text-ink decoration-transparent hover:text-navy hover:decoration-gold' => ! $childCurrent,
                                                    ])
                                                >{{ $child->label }}</{{ $childTag }}>

                                                @if ($child->children->isNotEmpty())
                                                    <ul class="ml-1 border-l border-gold pl-4">
                                                        @foreach ($child->children as $grandchild)
                                                            @php
                                                                $grandchildCurrent = $currentPath !== null && $grandchild->isCurrent($currentPath);
                                                                $grandchildTag = $grandchild->url ? 'a' : 'span';
                                                            @endphp
                                                            <li>
                                                                <{{ $grandchildTag }}
                                                                    @if ($grandchild->url) href="{{ $grandchild->url }}" @endif
                                                                    @if ($grandchildCurrent) aria-current="page" @endif
                                                                    @class([
                                                                        'flex min-h-11 items-center text-base underline decoration-2 underline-offset-4',
                                                                        'font-semibold text-navy decoration-gold' => $grandchildCurrent,
                                                                        'text-ink decoration-transparent hover:text-navy hover:decoration-gold' => ! $grandchildCurrent,
                                                                    ])
                                                                >{{ $grandchild->label }}</{{ $grandchildTag }}>
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </details>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </nav>

            {{-- A column: the buttons are full width and 48 px high (no flex-1, which would shrink them to their text in a vertical stack). From 640 px they sit side by side. --}}
            <div data-drawer-buttons class="mt-auto flex flex-col gap-3 pt-8 pb-8 sm:flex-row">
                @foreach ($buttons as $node)
                    <x-button
                        :variant="$node->buttonStyle === \App\Enums\ButtonStyle::Solid ? 'gold' : 'outline'"
                        :href="$node->url"
                        :as="$node->url ? null : 'span'"
                        class="w-full sm:flex-1"
                    >{{ $node->label }}</x-button>
                @endforeach
            </div>
        </x-container>
    </div>
</div>
