{{--
    The one button of the site: a pill. A link when href is given, a <button type="button"> otherwise.

    variant  solid (navy fill, the main action; "primary" is another name for it), gold (gold fill, navy-deep text: the call to
             support, "Destek Ol"), outline (navy border), light (white fill, navy text: the action on a navy or photo surface,
             where a navy button has no contrast), ghost (white border and text: the second action beside a gold or light one on a
             navy or photo surface) or text (underlined navy text). Default solid.
    size     md (48 px high, forms, the desktop header and the mobile drawer), sm (44 px high, the mobile header) or lg (56 px high,
             18/21 px text: the big calls on the home page, "Haberi oku" and "Üye Ol"). Default md.
    href     address; makes it an <a>.
    as       "span": an inert, dimmed look-alike (no hover) for a menu button whose item has no address yet. Never prints an empty href.

    Extra attributes (type, id, aria-*, data-*, class, @click …) go on the element. Colours come from the tokens;
    on a navy surface (<x-section tone="navy">) the focus ring is light gold through data-surface, set there.
--}}
@props(['variant' => 'solid', 'size' => 'md', 'href' => null, 'as' => null])

@php
    $inert = $as === 'span';

    // [resting look, hover look]; the inert span keeps the resting look only.
    [$resting, $hover] = match ($variant) {
        'solid', 'primary' => ['border-2 border-navy bg-navy text-white', 'hover:border-navy-dark hover:bg-navy-dark hover:shadow-card'],
        'gold' => ['border-2 border-gold bg-gold text-navy-deep', 'hover:border-gold-light hover:bg-gold-light hover:shadow-card'],
        'outline' => ['border-2 border-navy bg-transparent text-navy', 'hover:bg-navy hover:text-white'],
        'text' => ['border-2 border-transparent bg-transparent text-navy underline decoration-gold decoration-2 underline-offset-4', 'hover:text-gold-deep'],
        'light' => ['border-2 border-white bg-white text-navy', 'hover:border-sky hover:bg-sky hover:shadow-card'],
        'ghost' => ['border-2 border-white/80 bg-transparent text-white', 'hover:border-white hover:bg-white hover:text-navy'],
        default => throw new \InvalidArgumentException("Unknown button variant [{$variant}]."),
    };

    $variantClass = $inert ? $resting.' cursor-default opacity-60' : $resting.' '.$hover;

    $sizeClass = match ($size) {
        'md' => 'min-h-12',
        'sm' => 'min-h-11',
        'lg' => 'min-h-14',
        default => throw new \InvalidArgumentException("Unknown button size [{$size}]."),
    };

    // The text variant is link-like: it keeps the height but has no side padding of its own.
    $padding = $variant === 'text' ? '' : match ($size) { 'sm' => 'px-4', 'lg' => 'px-8', default => 'px-6' };

    $classes = ['inline-flex items-center justify-center gap-2 rounded-full text-center '.($size === 'lg' ? 'text-lg' : 'text-base').' font-semibold whitespace-nowrap transition duration-200', $variantClass, $sizeClass, $padding];

    $tag = $inert ? 'span' : (filled($href) ? 'a' : 'button');
@endphp

@if ($tag === 'a')
    <a href="{{ $href }}" data-variant="{{ $variant }}" data-size="{{ $size }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@elseif ($tag === 'span')
    <span data-variant="{{ $variant }}" data-size="{{ $size }}" {{ $attributes->class($classes) }}>{{ $slot }}</span>
@else
    <button {{ $attributes->merge(['type' => 'button'])->class($classes) }} data-variant="{{ $variant }}" data-size="{{ $size }}">{{ $slot }}</button>
@endif
