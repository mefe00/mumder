{{--
    The header entry whose children have children of their own (Hakkımızda): a 720 px panel under the entry.
    Each child is a column heading with its own children listed below it, in at most three columns balanced by
    length. On the right, an intro box on a navy-tint ground when the top-level item has a description
    (MenuNode::$description, written in the panel); a link "{label} sayfası" when the item has an address.
    No description, no box: then a link bar "{label} sayfası" closes the panel instead (when the item has an address
    that none of its children already points to), so the item's own page stays reachable. With the box, its link does it.

    node, panel-id, current-path: as in <x-nav.dropdown>, which prints the button and the panel frame.
--}}
@props(['node', 'panelId', 'currentPath' => null])

@php
    // Contiguous columns of about equal weight: a child counts 1 plus its own children.
    $weights = $node->children->map(fn ($child) => 1 + $child->children->count())->values();
    $target = max(1, (int) ceil($weights->sum() / 3));
    $columns = [];
    $column = [];
    $filled = 0;

    foreach ($node->children->values() as $index => $child) {
        if ($column !== [] && count($columns) < 2 && $filled + $weights[$index] / 2 > $target) {
            $columns[] = $column;
            $column = [];
            $filled = 0;
        }

        $column[] = $child;
        $filled += $weights[$index];
    }

    if ($column !== []) {
        $columns[] = $column;
    }

    $ownLink = ! filled($node->description) && filled($node->url) && ! $node->children->contains(fn ($child) => $child->url === $node->url);
@endphp

<x-nav.dropdown :node="$node" :panel-id="$panelId" :current-path="$currentPath" :wide="true">
    <div class="flex">
        {{-- Auto-sized columns: each grows up to its longest line and the rest goes to the column with the longest heading. --}}
        <div class="grid min-w-0 flex-1 auto-cols-auto grid-flow-col gap-x-6 p-6">
            @foreach ($columns as $column)
                <div data-mega-column class="min-w-0 space-y-4">
                    @foreach ($column as $child)
                        @php
                            $headingCurrent = $currentPath !== null && $child->isCurrent($currentPath);
                            $headingTag = $child->url ? 'a' : 'span';
                        @endphp
                        <div>
                            <p class="font-serif text-base font-semibold text-navy">
                                <{{ $headingTag }}
                                    data-mega-heading
                                    @if ($child->url) href="{{ $child->url }}" @endif
                                    @if ($headingCurrent) aria-current="page" @endif
                                    @class([
                                        'flex min-h-10 items-center',
                                        'underline decoration-2 underline-offset-4 hover:decoration-current' => $child->url,
                                        'decoration-navy' => $headingCurrent,
                                        'decoration-transparent' => $child->url && ! $headingCurrent,
                                    ])
                                >{{ $child->label }}</{{ $headingTag }}>
                            </p>

                            @if ($child->children->isNotEmpty())
                                <ul>
                                    @foreach ($child->children as $grandchild)
                                        @php
                                            $current = $currentPath !== null && $grandchild->isCurrent($currentPath);
                                            $tag = $grandchild->url ? 'a' : 'span';
                                        @endphp
                                        <li>
                                            <{{ $tag }}
                                                @if ($grandchild->url) href="{{ $grandchild->url }}" @endif
                                                @if ($current) aria-current="page" @endif
                                                @class([
                                                    'flex min-h-10 items-center text-base transition-colors duration-150',
                                                    'underline decoration-2 underline-offset-4 hover:text-navy' => $grandchild->url,
                                                    'font-semibold text-navy decoration-navy' => $current,
                                                    'text-ink decoration-transparent hover:decoration-current' => ! $current,
                                                ])
                                            >{{ $grandchild->label }}</{{ $tag }}>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>

        @if (filled($node->description))
            <div data-mega-intro class="flex w-52 shrink-0 flex-col justify-center bg-navy-tint p-6">
                <p class="font-serif text-lg font-semibold text-navy">{{ $node->label }}</p>
                <p class="mt-2 text-base text-ink">{{ $node->description }}</p>

                @if ($node->url)
                    <a href="{{ $node->url }}" class="mt-4 inline-flex min-h-11 self-start items-center gap-1 text-base font-medium text-navy underline decoration-transparent decoration-2 underline-offset-4 transition-colors duration-150 hover:decoration-current">
                        {{ $node->label }} sayfası
                        <x-icon name="arrow-right" class="size-4" />
                    </a>
                @endif
            </div>
        @endif
    </div>

    @if ($ownLink)
        <div class="border-t border-line px-6">
            <a data-panel-link href="{{ $node->url }}" class="inline-flex min-h-11 items-center gap-1 text-base font-semibold text-navy underline decoration-transparent decoration-2 underline-offset-4 transition-colors duration-150 hover:decoration-current">
                {{ $node->label }} sayfası
                <x-icon name="arrow-right" class="size-4" />
            </a>
        </div>
    @endif
</x-nav.dropdown>
