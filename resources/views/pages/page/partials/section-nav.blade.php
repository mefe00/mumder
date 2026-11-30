{{-- Pages of the same section ($sectionNav: list of {label, url, active}); the current one is marked. Prints nothing when the section has one page or none. --}}
@if (count($sectionNav) > 1)
    <nav aria-label="Bölümdeki sayfalar" data-section-nav class="mt-12">
        <ul class="flex flex-wrap gap-x-6 gap-y-2">
            @foreach ($sectionNav as $item)
                <li>
                    <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif class="inline-flex min-h-10 items-center break-words text-navy underline decoration-transparent decoration-2 underline-offset-4 hover:decoration-current @if ($item['active']) font-semibold decoration-current @endif">{{ $item['label'] }}</a>
                </li>
            @endforeach
        </ul>
    </nav>
@endif
