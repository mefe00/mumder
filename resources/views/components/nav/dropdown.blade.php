{{--
    One header entry that opens a panel: a <li> with a disclosure button and its panel (not an ARIA menu).
    Behaviour is in resources/js/components/disclosure.js (Alpine.data('disclosure')).

    node         MenuNode of the top-level entry; its children are the links of the panel.
    panel-id     id of the panel (aria-controls of the button); unique per header.
    current-path path of the current request, or null.
    wide         the panel is a mega menu, up to 976 px wide under the header row (it is placed against the
                 header container, which is `relative`); then the slot holds its content instead of the plain list.

    A plain dropdown starts with "{label} sayfası" when the item has an address of its own that none of its children
    already points to (the item itself is a button, so this is the way to its page).

    The entry shows the 2 px navy underline when the current page is inside it. Hidden without JavaScript (x-cloak).
--}}
@props(['node', 'panelId', 'currentPath' => null, 'wide' => false])

@php
    $active = $currentPath !== null && $node->containsCurrent($currentPath);
    $ownLink = filled($node->url) && ! $node->children->contains(fn ($child) => $child->url === $node->url);
    $ownCurrent = $ownLink && $currentPath !== null && $node->isCurrent($currentPath);
@endphp

<li x-data="disclosure" x-bind="root" @class(['flex', 'relative' => ! $wide])>
    <button
        type="button"
        x-ref="trigger"
        x-bind="trigger"
        aria-expanded="false"
        aria-controls="{{ $panelId }}"
        @class([
            'group inline-flex h-full items-center gap-1 border-b-2 px-2 text-sm font-semibold whitespace-nowrap transition-colors duration-150 hover:text-navy xl:px-3 xl:text-base',
            'border-navy text-navy' => $active,
            'border-transparent text-ink' => ! $active,
        ])
    >
        {{ $node->label }}
        <x-icon name="chevron-down" class="size-4 transition-transform duration-150 group-aria-expanded:rotate-180" />
    </button>

    <div
        id="{{ $panelId }}"
        x-bind="panel"
        x-cloak
        @class([
            'absolute top-full left-0 z-50 rounded-b-md border border-t-0 border-line bg-white shadow-sm',
            'right-6 left-6 max-w-244' => $wide,
            'min-w-64 py-2' => ! $wide,
        ])
    >
        @if ($wide)
            {{ $slot }}
        @else
            <ul>
                @if ($ownLink)
                    <li class="mb-1 border-b border-line pb-1">
                        <a
                            data-panel-link
                            href="{{ $node->url }}"
                            @if ($ownCurrent) aria-current="page" @endif
                            @class([
                                'flex min-h-11 items-center gap-1 px-4 text-base font-semibold text-navy transition-colors duration-150 hover:bg-navy-tint',
                                'bg-navy-tint' => $ownCurrent,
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
                                'flex min-h-11 items-center px-4 text-base transition-colors duration-150',
                                'hover:bg-navy-tint hover:text-navy' => $child->url,
                                'bg-navy-tint font-semibold text-navy' => $current,
                                'text-ink' => ! $current,
                            ])
                        >{{ $child->label }}</{{ $tag }}>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</li>
