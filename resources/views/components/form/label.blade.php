{{--
    The visible name of a field. A required field says so in words, "(zorunlu)", never with an asterisk alone.

    for       id of the field (label only).
    required  adds "(zorunlu)".
    as        "label" (default) or "legend" (the name of a <fieldset>, see form/radio-group).
--}}
@props(['for' => null, 'required' => false, 'as' => 'label'])

@php
    $tag = in_array($as, ['label', 'legend'], true) ? $as : throw new \InvalidArgumentException("Unknown label element [{$as}].");
@endphp

<{{ $tag }} @if ($tag === 'label' && filled($for)) for="{{ $for }}" @endif {{ $attributes->class(['block text-base font-semibold text-ink']) }}>{{ $slot }} @if ($required)<span class="font-normal text-ink-muted">(zorunlu)</span>@endif</{{ $tag }}>
