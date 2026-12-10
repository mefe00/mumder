{{--
    One header entry that opens a panel: a <li> with a disclosure button and its panel (not an ARIA menu).
    Behaviour is in resources/js/components/disclosure.js (Alpine.data('disclosure')).

    node         MenuNode of the top-level entry; its children are the links of the panel.
    panel-id     id of the panel (aria-controls of the button); unique per header.
    current-path path of the current request, or null.
    wide         the panel is a mega menu: a rounded panel up to 1024 px wide, centred under the header bar (the bar is `relative`);
                 then the slot holds its content instead of the plain list. A plain dropdown is a rounded, shadowed list under its button.

    A plain dropdown starts with "{label} sayfası" when the item has an address of its own that none of its children
    already points to (the item itself is a button, so this is the way to its page).

    The entry shows a sky pill with a gold underline when the current page is inside it. Hidden without JavaScript (x-cloak).
    The panel starts with 12 px of transparent padding, so the pointer stays inside the entry while it moves down to it.
--}}
@props(['node', 'panelId', 'currentPath' => null, 'wide' => false])

@php
    $active = $currentPath !== null && $node->containsCurrent($currentPath);
    $ownLink = filled($node->url) && ! $node->children->contains(fn ($child) => $child->url === $node->url);
    $ownCurrent = $ownLink && $currentPath !== null && $node->isCurrent($currentPath);
@endphp

<li x-data="disclosure" x-bind="root" @class(['flex h-full items-center', 'relative' => ! $wide])>
    <button
        type="button"
        x-ref="trigger"
        x-bind="trigger"
        aria-expanded="false"
        aria-controls="{{ $panelId }}"
        @class([
            'group inline-flex min-h-11 items-center gap-1 rounded-full px-2 text-sm font-semibold whitespace-nowrap transition-colors duration-200 hover:bg-sky hover:text-navy xl:px-4 xl:text-menu',
            'bg-sky text-navy underline decoration-gold decoration-2 underline-offset-8' => $active,
            'text-ink' => ! $active,
        ])
    >
        {{ $node->label }}
        <x-icon name="chevron-down" class="size-4 transition-transform duration-200 group-aria-expanded:rotate-180" />
    </button>

    <div
        id="{{ $panelId }}"
        x-bind="panel"
        x-cloak
        data-surface="light"
        @class([
            'absolute top-full z-50 pt-3',
            'inset-x-0 flex justify-center' => $wide,
            'left-0' => ! $wide,
        ])
    >
        @if ($wide)
            <div class="w-full max-w-5xl overflow-hidden rounded-xl border border-line bg-white text-ink shadow-panel">
                {{ $slot }}
            </div>
        @else
            <ul class="min-w-64 space-y-1 rounded-xl border border-line bg-white p-2 text-ink shadow-panel">
                @if ($ownLink)
                    <li class="mb-1 border-b border-line pb-1">
                        <a
                            data-panel-link
                            href="{{ $node->url }}"
                            @if ($ownCurrent) aria-current="page" @endif
                            @class([
                                'flex min-h-11 items-center gap-1 rounded-lg px-3 text-base font-semibold text-navy transition-colors duration-200 hover:bg-sky hover:text-gold-deep focus-visible:bg-sky',
                                'bg-sky' => $ownCurrent,
                            ])
                        >
                            {{ $node->label }} sayfası
                            <x-icon name="arrow-right" class="size-4" />
                        </a>
                    </li>
                @endif
                @foreach ($node->children as $child)
                    @php
                        $current = $currentPath !== null && $child->isCurrent($currentPath);
                        $tag = $child->url ? 'a' : 'span';
                    @endphp
                    <li>
                        <{{ $tag }}
                            @if ($child->url) href="{{ $child->url }}" @endif
                            @if ($current) aria-current="page" @endif
                            @class([
                                'flex min-h-11 items-center rounded-lg px-3 text-base transition-colors duration-200',
                                'hover:bg-sky hover:text-navy focus-visible:bg-sky' => $child->url,
                                'bg-sky font-semibold text-navy' => $current,
                                'text-ink' => ! $current,
                            ])
                        >{{ $child->label }}</{{ $tag }}>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</li>
