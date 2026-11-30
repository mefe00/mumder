{{--
    Breadcrumb trail: <nav aria-label="Sayfa yolu"><ol>. The last item is the current page: plain text with aria-current="page",
    whatever its url. An earlier item without a url is plain text too (a level that has no page of its own).

    items  list of array{label: string, url: ?string}, in order from the top. <x-page-header> adds "Ana Sayfa" in front;
           a bare <x-breadcrumb> prints exactly what it is given.
--}}
@props(['items' => []])

@php
    $items = array_values($items instanceof \Illuminate\Support\Collection ? $items->all() : (array) $items);
    $last = count($items) - 1;
@endphp

@if ($items !== [])
    <nav aria-label="Sayfa yolu" {{ $attributes }}>
        <ol class="flex flex-wrap items-center gap-x-2 text-sm text-ink-muted">
            @foreach ($items as $index => $item)
                <li class="flex min-w-0 items-center gap-x-2">
                    @if ($index === $last)
                        <span aria-current="page" class="break-words font-medium text-ink">{{ $item['label'] }}</span>
                    @else
                        @if (filled($item['url'] ?? null))
                            <a href="{{ $item['url'] }}" class="inline-flex min-h-6 items-center break-words underline decoration-transparent decoration-2 underline-offset-4 transition-colors duration-150 hover:text-navy hover:decoration-current">{{ $item['label'] }}</a>
                        @else
                            <span class="break-words">{{ $item['label'] }}</span>
                        @endif
                        <span aria-hidden="true">/</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>
@endif
