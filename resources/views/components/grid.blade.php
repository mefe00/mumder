{{--
    Equal-height grid for cards: <x-grid cols="2|3|4|5"> <li>…</li> </x-grid>. The cells are <li> elements of the caller.

    One column on mobile (mobile="2" for person cards), two from sm, then the given number from lg.
    cols="5" is four columns on lg and five only from xl. Four and five columns take three from md,
    so a tablet does not get two huge cells. Cells stretch to the tallest one; cards inside use h-full.
--}}
@props(['cols' => '3', 'mobile' => '1'])

@php
    $columns = match ((string) $cols) {
        '2' => 'sm:grid-cols-2',
        '3' => 'sm:grid-cols-2 lg:grid-cols-3',
        '4' => 'sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4',
        '5' => 'sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5',
        default => throw new \InvalidArgumentException("Unknown grid columns [{$cols}]."),
    };

    $start = match ((string) $mobile) {
        '1' => 'grid-cols-1',
        '2' => 'grid-cols-2',
        default => throw new \InvalidArgumentException("Unknown mobile grid columns [{$mobile}]."),
    };
@endphp

<ul role="list" {{ $attributes->class(['grid items-stretch gap-x-6 gap-y-8', $start, $columns]) }}>
    {{ $slot }}
</ul>
