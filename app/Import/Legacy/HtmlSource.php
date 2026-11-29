<?php

namespace App\Import\Legacy;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

/**
 * A static page of the old site, read through DOMDocument and DOMXPath. Elements are found by CSS class
 * (a whole class token, so "card" does not match "project-card"). Nothing is written back.
 */
final class HtmlSource
{
    private function __construct(
        private readonly DOMDocument $dom,
        private readonly DOMXPath $xpath,
    ) {}

    /**
     * Null when the file cannot be read, is empty or cannot be parsed at all. Sloppy markup (a missing
     * space between attributes, unclosed tags) is parsed as a browser would; libxml's own warnings about
     * it are collected and dropped, while a document that cannot be loaded is reported as null.
     */
    public static function fromFile(string $path): ?self
    {
        $content = is_file($path) ? file_get_contents($path) : false;

        if ($content === false || trim($content) === '') {
            return null;
        }

        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);

        try {
            // The XML declaration makes libxml read the bytes as UTF-8 whatever the meta tag says.
            $loaded = $dom->loadHTML('<?xml encoding="UTF-8">'.$content, LIBXML_NONET | LIBXML_COMPACT);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        if ($loaded === false || ! $dom->documentElement instanceof DOMElement) {
            return null;
        }

        return new self($dom, new DOMXPath($dom));
    }

    /**
     * Every element that carries the class, in document order.
     *
     * @return list<DOMElement>
     */
    public function all(string $cssClass, ?DOMElement $in = null): array
    {
        return $this->query($this->classQuery($cssClass, $in !== null), $in);
    }

    public function first(?DOMElement $in, string $cssClass): ?DOMElement
    {
        if (! $in instanceof DOMElement) {
            return null;
        }

        return $this->all($cssClass, $in)[0] ?? null;
    }

    /**
     * First descendant with the given tag name (img, h3, p ...).
     */
    public function tag(?DOMElement $in, string $tag): ?DOMElement
    {
        if (! $in instanceof DOMElement || preg_match('/^[a-z][a-z0-9]*$/i', $tag) !== 1) {
            return null;
        }

        return $this->query('.//'.strtolower($tag), $in)[0] ?? null;
    }

    public function hasId(string $id): bool
    {
        return $this->query('//*[@id='.$this->literal($id).']') !== [];
    }

    public function attr(?DOMElement $element, string $name): ?string
    {
        if (! $element instanceof DOMElement || ! $element->hasAttribute($name)) {
            return null;
        }

        return $element->getAttribute($name);
    }

    /**
     * Markup between the opening and the closing tag.
     */
    public function innerHtml(DOMElement $element): string
    {
        $html = '';

        foreach ($element->childNodes as $child) {
            $html .= $this->dom->saveHTML($child);
        }

        return $html;
    }

    /**
     * Visible text with every run of whitespace (non-breaking spaces too) collapsed to one space.
     */
    public function text(?DOMElement $element): string
    {
        if (! $element instanceof DOMElement) {
            return '';
        }

        return trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $element->textContent));
    }

    /**
     * @return list<DOMElement>
     */
    private function query(string $expression, ?DOMNode $context = null): array
    {
        $nodes = $context instanceof DOMNode ? $this->xpath->query($expression, $context) : $this->xpath->query($expression);
        $elements = [];

        foreach ($nodes === false ? [] : $nodes as $node) {
            if ($node instanceof DOMElement) {
                $elements[] = $node;
            }
        }

        return $elements;
    }

    private function classQuery(string $cssClass, bool $relative): string
    {
        return ($relative ? './/' : '//').'*[contains(concat(" ", normalize-space(@class), " "), '.$this->literal(' '.$cssClass.' ').')]';
    }

    private function literal(string $value): string
    {
        return str_contains($value, '"') ? "'".$value."'" : '"'.$value.'"';
    }
}
