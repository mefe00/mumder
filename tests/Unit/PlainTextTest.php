<?php

use App\Support\PlainText;

it('separates block elements with a space', function () {
    expect(PlainText::fromHtml('<p>Merhaba</p><p>Dünya</p>'))->toBe('Merhaba Dünya');
});

it('does not split a word at inline tags', function () {
    expect(PlainText::fromHtml('<p>Bir <strong>kalın</strong>söz</p>'))->toBe('Bir kalınsöz');
});

it('decodes entities and collapses whitespace', function () {
    expect(PlainText::fromHtml("<p>Ar &amp; Ge</p>\n\n<p>  iki   boşluk </p>"))->toBe('Ar & Ge iki boşluk');
});

it('returns an empty string for null', function () {
    expect(PlainText::fromHtml(null))->toBe('');
});

it('keeps text at the limit and truncates longer text with an ellipsis', function () {
    expect(PlainText::limit(str_repeat('a', 10), 10))->toBe(str_repeat('a', 10));

    $long = PlainText::limit(str_repeat('ğ', 30), 10);

    expect($long)->toBe(str_repeat('ğ', 9).'…')
        ->and(mb_strlen($long))->toBe(10);
});

it('trims trailing whitespace before the ellipsis', function () {
    expect(PlainText::limit('abcd efghij', 6))->toBe('abcd…');
});
