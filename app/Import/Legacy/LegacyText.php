<?php

namespace App\Import\Legacy;

/**
 * Turkish-aware text helpers for comparing old names.
 */
final class LegacyText
{
    /**
     * Turkish lowercase: "I" becomes "ı" and "İ" becomes "i" (mb_strtolower would turn "İ" into "i" plus a combining dot).
     */
    public static function lower(string $s): string
    {
        return mb_strtolower(strtr($s, ['I' => 'ı', 'İ' => 'i']), 'UTF-8');
    }

    /**
     * True when the text has at least two letters and none of them is lowercase.
     */
    public static function isAllCaps(string $s): bool
    {
        return preg_match_all('/\p{L}/u', $s) >= 2 && preg_match('/\p{Ll}/u', $s) !== 1;
    }

    /**
     * Name for comparing people: Turkish lowercase, titles (prof. dr., doç. dr., dr., av.) and
     * punctuation dropped, whitespace collapsed.
     */
    public static function personKey(string $name): string
    {
        $key = trim(self::lower($name));

        // A title is followed by a dot or whitespace; "avni" and "draman" are names, not titles.
        $title = '/^(?:prof\.?\s*dr|doç\.?\s*dr|dr|av)(?:\.\s*|\s+)/u';

        while (preg_match($title, $key) === 1) {
            $key = preg_replace($title, '', $key, 1) ?? $key;
        }

        $key = preg_replace('/[^\p{L}\p{N}\s]/u', '', $key) ?? $key;

        return trim(preg_replace('/\s+/u', ' ', $key) ?? $key);
    }
}
