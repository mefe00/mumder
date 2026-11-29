<?php

use App\Import\Legacy\TermParser;

it('splits the old term text into year ranges', function (?string $text, ?array $expected) {
    expect(TermParser::parse($text))->toBe($expected);
})->with([
    'two ranges' => ['1994-1996 | 1999-2003', [[1994, 1996], [1999, 2003]]],
    'until today' => ['2025 - Günümüz', [[2025, null]]],
    'until today in lower case' => ['2025 - günümüz', [[2025, null]]],
    'single year' => ['2003', [[2003, 2003]]],
    'en dash' => ['1996–1997', [[1996, 1997]]],
    'extra spaces' => ['  1996  -  1997  ', [[1996, 1997]]],
    'range and single year' => ['1990 | 1994-1996', [[1990, 1990], [1994, 1996]]],
    'free text' => ['Kurucu dönem', null],
    'one bad part spoils all' => ['1994-1996 | belli değil', null],
    'trailing separator' => ['1994-1996 |', null],
    'three digit year' => ['994-996', null],
    'empty' => ['', null],
    'blank' => ['   ', null],
    'null' => [null, null],
]);
