{{--
    The one button of the site. A link when href is given, a <button type="button"> otherwise.

    variant  solid (navy fill, the main action), outline (navy border) or text (underlined navy text). Default solid.
    size     md (48 px high, forms and the mobile drawer) or sm (44 px high, the header). Default md.
    href     address; makes it an <a>.
    as       "span": an inert, dimmed look-alike (no hover) for a menu button whose item has no address yet. Never prints an empty href.

    Extra attributes (type, id, aria-*, data-*, class, @click …) go on the element. Colours come from the tokens;
    on a navy surface (<x-section tone="navy">) the focus ring is white through data-surface, set there.
--}}
@props(['variant' => 'solid', 'size' => 'md', 'href' => null, 'as' => null])

@php
    $inert = $as === 'span';

    // [resting look, hover look]; the inert span keeps the resting look only.
    [$resting, $hover] = match ($variant) {
        'solid' => ['border border-navy bg-navy text-white', 'hover:border-navy-dark hover:bg-navy-dark'],
        'outline' => ['border border-navy bg-transparent text-navy', 'hover:bg-navy-tint'],
        'text' => ['border border-transparent bg-transparent text-navy underline decoration-transparent decoration-2 underline-offset-4', 'hover:decoration-current'],
        default => throw new \InvalidArgumentException("Unknown button variant [{$variant}]."),
    };

    $variantClass = $inert ? $resting.' cursor-default opacity-60' : $resting.' '.$hover;

    $sizeClass = match ($size) {
        'md' => 'min-h-12',
        'sm' => 'min-h-11',
        default => throw new \InvalidArgumentException("Unknown button size [{$size}]."),
    };

    // The text variant is link-like: it keeps the height but has no side padding of its own.
    $padding = $variant === 'text' ? '' : ($size === 'sm' ? 'px-4' : 'px-6');

    $classes = ['inline-flex items-center justify-center gap-2 rounded-md text-center text-base font-semibold whitespace-nowrap transition-colors duration-150', $variantClass, $sizeClass, $padding];

    $tag = $inert ? 'span' : (filled($href) ? 'a' : 'button');
@endphp

@if ($tag === 'a')
    <a href="{{ $href }}" data-variant="{{ $variant }}" data-size="{{ $size }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@elseif ($tag === 'span')
    <span data-variant="{{ $variant }}" data-size="{{ $size }}" {{ $attributes->class($classes) }}>{{ $slot }}</span>
@else
    <button {{ $attributes->merge(['type' => 'button'])->class($classes) }} data-variant="{{ $variant }}" data-size="{{ $size }}">{{ $slot }}</button>
@endif
