{{--
    Breadcrumb trail: <nav aria-label="Sayfa yolu"><ol>. The last item is the current page: plain text with aria-current="page",
    whatever its url. An earlier item without a url is plain text too (a level that has no page of its own).

    items  list of array{label: string, url: ?string}, in order from the top. <x-page-header> adds "Ana Sayfa" in front;
           a bare <x-breadcrumb> prints exactly what it is given.
    tone   light (default, on a light ground) or dark (on a navy ground).
--}}
@props(['items' => [], 'tone' => 'light'])

@php
    $items = array_values($items instanceof \Illuminate\Support\Collection ? $items->all() : (array) $items);
    $last = count($items) - 1;
    $dark = $tone === 'dark';
@endphp

@if ($items !== [])
    <nav aria-label="Sayfa yolu" {{ $attributes }}>
        <ol @class(['flex flex-wrap items-center gap-x-2 text-sm', 'text-ink-muted' => ! $dark, 'text-navy-line' => $dark])>
            @foreach ($items as $index => $item)
                <li class="flex min-w-0 items-center gap-x-2">
                    @if ($index === $last)
                        <span aria-current="page" @class(['break-words font-semibold', 'text-ink' => ! $dark, 'text-white' => $dark])>{{ $item['label'] }}</span>
                    @else
                        @if (filled($item['url'] ?? null))
                            <a href="{{ $item['url'] }}" @class(['inline-flex min-h-8 items-center break-words underline decoration-transparent decoration-2 underline-offset-4 transition-colors duration-200 hover:decoration-gold', 'hover:text-navy' => ! $dark, 'hover:text-white' => $dark])>{{ $item['label'] }}</a>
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
