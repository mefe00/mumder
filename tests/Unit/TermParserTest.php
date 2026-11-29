<?php

use App\Import\Legacy\TermParser;

it('splits the old term text into year ranges', function (?string $text, ?array $expected) {
    expect(TermParser::parse($text))->toBe($expected);
})->with([
    'two ranges' => ['1990-1992 | 1995-1999', [[1990, 1992], [1995, 1999]]],
    'until today' => ['2025 - Günümüz', [[2025, null]]],
    'until today in lower case' => ['2025 - günümüz', [[2025, null]]],
    'single year' => ['2003', [[2003, 2003]]],
    'en dash' => ['1996–1997', [[1996, 1997]]],
    'extra spaces' => ['  1996  -  1997  ', [[1996, 1997]]],
    'range and single year' => ['1990 | 1990-1992', [[1990, 1990], [1990, 1992]]],
    'free text' => ['Kurucu dönem', null],
    'one bad part spoils all' => ['1990-1992 | belli değil', null],
    'trailing separator' => ['1990-1992 |', null],
    'three digit year' => ['994-996', null],
    'empty' => ['', null],
    'blank' => ['   ', null],
    'null' => [null, null],
]);
