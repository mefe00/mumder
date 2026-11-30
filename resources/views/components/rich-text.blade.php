{{--
    Body text written in the panel's rich editor (news, pages). The HTML is cleaned with App\Support\RichText::clean()
    every time it is printed and wrapped in .rich-text (resources/css/app.css), which styles h2/h3, lists, quotes, links
    and tables. Alignment is never printed. Every table sits in a region that scrolls sideways, so a wide table
    cannot widen the page; the region can be reached with the keyboard.

    html  the raw body (a model attribute). Prints nothing when it is empty.
--}}
@props(['html' => null])

@php
    $clean = \App\Support\RichText::clean($html);

    // A sanitized <table> never carries attributes, so the opening and closing tags are replaced as they are.
    $clean = str_replace(
        ['<table>', '</table>'],
        ['<div role="region" tabindex="0" aria-label="Tablo, yatay kaydırılabilir" class="overflow-x-auto"><table>', '</table></div>'],
        $clean,
    );
@endphp

@if ($clean !== '')
    <div {{ $attributes->class(['rich-text']) }}>{!! $clean !!}</div>
@endif
