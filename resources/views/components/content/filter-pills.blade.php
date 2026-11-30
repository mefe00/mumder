{{--
    A row of filter pills, each a link (the news type, the project status). The active pill is navy and carries aria-current="page";
    the others are outlined. The links are plain pages (?tur=, ?durum=), so the filter works without script.

    label    accessible name of the nav ("Tür süzgeci").
    options  list of array{label: string, href: string, active: bool}, "Tümü" first.
--}}
@props(['label', 'options'])

<nav aria-label="{{ $label }}" {{ $attributes }}>
    <ul role="list" class="flex flex-wrap gap-2">
        @foreach ($options as $option)
            <li>
                <x-button
                    :variant="$option['active'] ? 'solid' : 'outline'"
                    size="sm"
                    :href="$option['href']"
                    :aria-current="$option['active'] ? 'page' : null"
                >{{ $option['label'] }}</x-button>
            </li>
        @endforeach
    </ul>
</nav>
