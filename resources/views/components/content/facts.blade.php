{{--
    The side card of a detail page: a gold bar, a heading and a list of label / value rows (date, time, place, status),
    with room for buttons under it. Sky by default, navy for a card that should stand out.

    title   heading (an h2).
    rows    list of array{label: string, value: string, datetime?: string}: with datetime the value is a <time>.
    tone    sky (default) or navy.
    slot    optional: buttons under the rows.
--}}
@props(['title', 'rows' => [], 'tone' => 'sky'])

@php
    $dark = $tone === 'navy';
    $id = 'facts-'.\Illuminate\Support\Str::slug($title);
@endphp

<aside aria-labelledby="{{ $id }}" {{ $attributes->class(['rounded-xl p-6 md:p-8', 'bg-sky text-ink' => ! $dark, 'ground-navy text-white shadow-card' => $dark]) }} @if ($dark) data-surface="dark" @endif>
    <span aria-hidden="true" @class(['title-bar', 'bg-gold-light!' => $dark])></span>
    <h2 id="{{ $id }}" @class(['mt-4 font-serif text-xl', 'text-navy' => ! $dark, 'text-white' => $dark])>{{ $title }}</h2>

    @if ($rows !== [])
        <dl @class(['mt-5 divide-y', 'divide-navy/15' => ! $dark, 'divide-white/20' => $dark])>
            @foreach ($rows as $row)
                <div class="py-3 first:pt-0 last:pb-0">
                    <dt @class(['text-sm font-semibold', 'text-gold-deep' => ! $dark, 'text-gold-light' => $dark])>{{ $row['label'] }}</dt>
                    <dd class="mt-1 text-base break-words">
                        @if (filled($row['datetime'] ?? null))
                            <time datetime="{{ $row['datetime'] }}">{{ $row['value'] }}</time>
                        @else
                            {{ $row['value'] }}
                        @endif
                    </dd>
                </div>
            @endforeach
        </dl>
    @endif

    @if (trim((string) $slot) !== '')
        <div class="mt-6 flex flex-col items-start gap-3">{{ $slot }}</div>
    @endif
</aside>
