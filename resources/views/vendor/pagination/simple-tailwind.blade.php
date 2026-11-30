{{-- Previous / next only (simple pagination), the same pills as tailwind.blade.php. --}}
@php
    $pill = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-full border-2 px-5 text-base font-semibold transition duration-200';
@endphp

@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('pagination.navigation') }}">
        <ul role="list" class="flex flex-wrap items-center justify-center gap-2">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="{{ $pill }} border-line text-ink-muted"><x-icon name="arrow-left" />{{ __('pagination.previous') }}</span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $pill }} border-navy bg-white text-navy hover:bg-navy hover:text-white"><x-icon name="arrow-left" />{{ __('pagination.previous') }}</a>
                @endif
            </li>
            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $pill }} border-navy bg-white text-navy hover:bg-navy hover:text-white">{{ __('pagination.next') }}<x-icon name="arrow-right" /></a>
                @else
                    <span class="{{ $pill }} border-line text-ink-muted">{{ __('pagination.next') }}<x-icon name="arrow-right" /></span>
                @endif
            </li>
        </ul>
    </nav>
@endif
