{{--
    Pagination of the site (replaces Laravel's pagination::tailwind): pills, in Turkish, 44 px targets.
    From 640 px the page numbers are listed; below that a phone shows "Sayfa 2 / 5" between "Önceki" and "Sonraki", so the row never
    grows wider than the screen. The current page is the navy pill (aria-current="page"); a link that cannot be followed is a
    dimmed pill, not a link. The summary line says which records are on the page.

    Needs: $paginator (LengthAwarePaginator), $elements (the page links and the "..." gaps).
--}}
@php
    $pill = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-full border-2 text-base font-semibold transition duration-200';
    $action = $pill.' px-5 border-navy bg-white text-navy hover:bg-navy hover:text-white';
    $actionOff = $pill.' px-5 border-line bg-transparent text-ink-muted';
    $number = $pill.' min-w-11 px-3';
@endphp

@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('pagination.navigation') }}" class="flex flex-col items-center gap-4">
        <ul role="list" class="flex flex-wrap items-center justify-center gap-2">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="{{ $actionOff }}"><x-icon name="arrow-left" />{{ __('pagination.previous') }}</span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $action }}"><x-icon name="arrow-left" />{{ __('pagination.previous') }}</a>
                @endif
            </li>

            <li class="px-2 text-base font-semibold text-navy sm:hidden">{{ __('pagination.current', ['page' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}</li>

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="hidden px-1 text-base text-ink-muted sm:block" aria-hidden="true">…</li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li class="hidden sm:block">
                            @if ($page === $paginator->currentPage())
                                <span aria-current="page" aria-label="{{ __('pagination.page', ['page' => $page]) }}" class="{{ $number }} border-navy bg-navy text-white">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" aria-label="{{ __('pagination.page', ['page' => $page]) }}" class="{{ $number }} border-line-cool bg-white text-navy hover:border-navy hover:bg-sky">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $action }}">{{ __('pagination.next') }}<x-icon name="arrow-right" /></a>
                @else
                    <span class="{{ $actionOff }}">{{ __('pagination.next') }}<x-icon name="arrow-right" /></span>
                @endif
            </li>
        </ul>

        <p class="text-center text-base text-ink-muted">{{ __('pagination.summary', ['total' => $paginator->total(), 'first' => $paginator->firstItem(), 'last' => $paginator->lastItem()]) }}</p>
    </nav>
@endif
