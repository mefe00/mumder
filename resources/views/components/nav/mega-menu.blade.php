{{--
    The header entry whose children have children of their own (Hakkımızda): a rounded, shadowed panel (up to 1024 px) centred under the header bar (direction A's mega menu).
    Each child is a column heading with its own children listed below it, in at most three columns balanced by
    length. On the right, an intro box with white text on a navy ground when the top-level item has a description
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
        <div class="grid min-w-0 flex-1 auto-cols-auto grid-flow-col gap-x-6 p-6 xl:gap-x-8 xl:p-8">
            @foreach ($columns as $column)
                <div data-mega-column class="min-w-0 space-y-4">
                    @foreach ($column as $child)
                        @php
                            $headingCurrent = $currentPath !== null && $child->isCurrent($currentPath);
                            $headingTag = $child->url ? 'a' : 'span';
                        @endphp
                        <div>
                            <p class="font-serif text-lg font-semibold text-navy">
                                <{{ $headingTag }}
                                    data-mega-heading
                                    @if ($child->url) href="{{ $child->url }}" @endif
                                    @if ($headingCurrent) aria-current="page" @endif
                                    @class([
                                        'flex min-h-11 items-center rounded-lg px-2',
                                        'underline decoration-2 underline-offset-8 transition-colors duration-200 hover:bg-sky hover:text-gold-deep focus-visible:bg-sky' => $child->url,
                                        'decoration-gold' => $child->url,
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
                                                    'flex min-h-11 items-center rounded-lg px-2 text-base transition-colors duration-200',
                                                    'underline decoration-2 underline-offset-4 hover:bg-sky hover:text-navy hover:decoration-gold focus-visible:bg-sky' => $grandchild->url,
                                                    'font-semibold text-navy decoration-gold' => $current,
                                                    'text-ink decoration-transparent' => ! $current,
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
            <div data-mega-intro data-surface="dark" class="ground-navy flex w-60 shrink-0 flex-col justify-center p-6 text-white xl:w-72 xl:p-8">
                <p class="mt-5 font-serif text-xl font-semibold">{{ $node->label }}</p>
                <p class="mt-3 text-base text-navy-line">{{ $node->description }}</p>

                @if ($node->url)
                    <a href="{{ $node->url }}" class="mt-5 inline-flex min-h-11 items-center gap-2 self-start font-semibold text-gold-light transition-colors duration-200 hover:text-white">
                        {{ $node->label }} sayfası
                        <x-icon name="arrow-right" class="size-4" />
                    </a>
                @endif
            </div>
        @endif
    </div>

    @if ($ownLink)
        <div class="border-t border-line px-6 py-2 xl:px-8">
            <a data-panel-link href="{{ $node->url }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg px-2 text-base font-semibold text-navy underline decoration-gold decoration-2 underline-offset-4 transition-colors duration-200 hover:bg-sky hover:text-gold-deep focus-visible:bg-sky">
                {{ $node->label }} sayfası
                <x-icon name="arrow-right" class="size-4" />
            </a>
        </div>
    @endif
</x-nav.dropdown>
