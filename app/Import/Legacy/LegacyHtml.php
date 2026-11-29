<?php

namespace App\Import\Legacy;

use App\Support\RichText;

/**
 * Turns the old site's HTML into what the new rich text editor accepts, and measures what that cost.
 */
final class LegacyHtml
{
    /** Elements a div must not contain if it is to become a paragraph. */
    private const BLOCKS = 'p|div|ul|ol|li|table|thead|tbody|tr|td|th|h[1-6]|blockquote|hr|pre|section|article|header|footer|figure|form';

    private const NBSP = ['&nbsp;', '&#160;', '&#xA0;', '&#xa0;', "\u{00A0}"];

    /**
     * Null for empty content. Non-breaking spaces become spaces, a div with no block inside becomes a
     * paragraph, h5 and h6 become h4; the result then goes through RichText::clean().
     */
    public static function toRichText(?string $html): ?string
    {
        $html = trim((string) $html);

        if ($html === '') {
            return null;
        }

        $html = str_ireplace(self::NBSP, ' ', $html);
        $html = preg_replace('#<(/?)h[56](?=[\s>/])#i', '<$1h4', $html) ?? $html;
        $html = self::divsToParagraphs($html);

        $clean = trim(RichText::clean($html));

        return self::normalize(self::strip($clean)) === '' ? null : $clean;
    }

    /**
     * Text without tags: extra whitespace collapsed, cut at a word boundary with "…" when longer than
     * $limit, never more than $limit characters in total. Null for empty content.
     */
    public static function plainText(?string $html, int $limit): ?string
    {
        $text = self::normalize(self::strip((string) $html, spaceBlocks: true));

        if ($text === '') {
            return null;
        }

        if (mb_strlen($text) <= $limit) {
            return $text;
        }

        $room = max($limit - 1, 0);
        $cut = mb_substr($text, 0, $room);

        // Cut inside a word: fall back to the last space so no word is left half written.
        if (mb_substr($text, $room, 1) !== ' ' && ($space = mb_strrpos($cut, ' ')) !== false && $space > 0) {
            $cut = mb_substr($cut, 0, $space);
        }

        return rtrim($cut, " \t\n\r,;:.-").'…';
    }

    /**
     * Whether the visible text differs between the two sides (whitespace differences do not count).
     */
    public static function textLost(?string $before, ?string $after): bool
    {
        return self::normalize(self::strip((string) $before)) !== self::normalize(self::strip((string) $after));
    }

    /**
     * Replaces divs that hold no block element, innermost first, until none is left to replace.
     */
    private static function divsToParagraphs(string $html): string
    {
        $pattern = '#<div\b[^>]*>((?:(?!</?div\b).)*)</div\s*>#is';
        $blocks = '#<(?:'.self::BLOCKS.')(?=[\s>/])#i';

        do {
            $replaced = 0;

            $html = preg_replace_callback($pattern, function (array $m) use ($blocks, &$replaced): string {
                if (preg_match($blocks, $m[1]) === 1) {
                    return $m[0];
                }

                $replaced++;

                return '<p>'.$m[1].'</p>';
            }, $html) ?? $html;
        } while ($replaced > 0);

        return $html;
    }

    private static function strip(string $html, bool $spaceBlocks = false): string
    {
        $html = preg_replace('#<(script|style)\b.*?</\1\s*>#is', $spaceBlocks ? '' : '$0', $html) ?? $html;

        if ($spaceBlocks) {
            $html = preg_replace('#</(?:p|div|li|h[1-6]|tr|td|th|blockquote|ul|ol|table)\s*>|<br\s*/?>#i', ' ', $html) ?? $html;
        }

        return html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    private static function normalize(string $text): string
    {
        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $text) ?? $text);
    }
}
