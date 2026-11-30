<?php

namespace App\Support;

/**
 * HTML to single-line plain text, for summaries and meta descriptions.
 */
final class PlainText
{
    /**
     * Block-level tags become a space so neighbouring paragraphs do not glue words together;
     * inline tags (<b>, <em>, <a>...) are removed without a gap so they never split a word.
     */
    public static function fromHtml(?string $html): string
    {
        $html = preg_replace('/<\/?(?:address|article|aside|blockquote|br|dd|details|div|dl|dt|figcaption|figure|footer|h[1-6]|header|hr|li|main|nav|ol|p|pre|section|summary|table|tbody|td|tfoot|th|thead|tr|ul)\b[^>]*>/i', ' ', (string) $html) ?? '';
        $text = html_entity_decode(preg_replace('/<[^>]*>/', '', $html) ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }

    /**
     * Cuts text longer than $length to exactly $length characters, the last one being an ellipsis.
     */
    public static function limit(string $text, int $length): string
    {
        if (mb_strlen($text) <= $length) {
            return $text;
        }

        return rtrim(mb_substr($text, 0, $length - 1)).'…';
    }
}
