<?php

namespace App\Import\Legacy;

/**
 * Splits the old "donem" text ("1990-1992 | 1995-1999", "2025 - Günümüz", "2003") into year ranges.
 */
final class TermParser
{
    /**
     * Each range is [start, end]; end is null for "Günümüz" (still serving). A single year is a range
     * from that year to itself. Null when the text is empty or any part does not fit the pattern: the
     * caller then writes one row without years and reports the text.
     *
     * @return list<array{0: ?int, 1: ?int}>|null
     */
    public static function parse(?string $text): ?array
    {
        $text = trim((string) $text);

        if ($text === '') {
            return null;
        }

        $terms = [];

        foreach (explode('|', $text) as $part) {
            if (preg_match('/^\s*(\d{4})\s*[-–]\s*(\d{4}|Günümüz)\s*$/iu', $part, $m) === 1) {
                $terms[] = [(int) $m[1], ctype_digit($m[2]) ? (int) $m[2] : null];
            } elseif (preg_match('/^\s*(\d{4})\s*$/u', $part, $m) === 1) {
                $terms[] = [(int) $m[1], (int) $m[1]];
            } else {
                return null;
            }
        }

        return $terms;
    }
}
