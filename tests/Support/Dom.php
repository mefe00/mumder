<?php

namespace Tests\Support;

use DOMDocument;
use DOMNodeList;
use DOMXPath;
use InvalidArgumentException;

/**
 * Small XPath helper for markup tests.
 */
final class Dom
{
    public static function count(string $html, string $xpath): int
    {
        return self::query($html, $xpath)->length;
    }

    public static function query(string $html, string $xpath): DOMNodeList
    {
        $previous = libxml_use_internal_errors(true);

        try {
            $document = new DOMDocument;
            // The XML declaration makes libxml read the markup as UTF-8 instead of Latin-1.
            $document->loadHTML('<?xml encoding="UTF-8">'.$html);

            $result = (new DOMXPath($document))->query($xpath);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        // An invalid expression is a bug in the test, not "no match".
        return $result === false ? throw new InvalidArgumentException("Invalid XPath: {$xpath}") : $result;
    }

    /**
     * Whitespace-normalised text of every node matched by the expression.
     *
     * @return list<string>
     */
    public static function texts(string $html, string $xpath): array
    {
        $texts = [];

        foreach (self::query($html, $xpath) as $node) {
            $texts[] = trim((string) preg_replace('/\s+/u', ' ', $node->textContent));
        }

        return $texts;
    }
}
