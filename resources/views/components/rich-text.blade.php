{{--
    Body text written in the panel's rich editor (news, pages). The HTML is cleaned with App\Support\RichText::clean()
    every time it is printed and wrapped in .rich-text (resources/css/app.css), which styles h2/h3, lists, quotes, links
    and tables. Alignment is never printed. Every table sits in a region that scrolls sideways, so a wide table
    cannot widen the page; the region can be reached with the keyboard.

    html    the raw body (a model attribute). Prints nothing when it is empty.
    lead    true: the first paragraph is one step bigger (serif, navy): the opening of a page, a letter, an article.
    letter  true: marks the last two paragraphs (name, role) as a signature under a gold line (the president's message). Independent of lead.
    The measure is 65 characters; the caller decides how wide the column around it is.
--}}
@props(['html' => null, 'lead' => false, 'letter' => false])

@php
    $clean = \App\Support\RichText::clean($html, allowImages: true);

    // A sanitized <table> never carries attributes, so the opening and closing tags are replaced as they are.
    $clean = str_replace(
        ['<table>', '</table>'],
        ['<div role="region" tabindex="0" aria-label="Tablo, yatay kaydırılabilir" class="overflow-x-auto"><table>', '</table></div>'],
        $clean,
    );

    $clean = preg_replace('/<img\s/', '<img loading="lazy" decoding="async" ', $clean) ?? $clean;
@endphp

@if ($clean !== '')
    <div {{ $attributes->class(['rich-text [&_img]:h-auto [&_img]:max-w-full [&_img]:rounded-lg']) }} @if ($lead) data-lead @endif @if ($letter) data-letter @endif>{!! $clean !!}</div>
@endif
