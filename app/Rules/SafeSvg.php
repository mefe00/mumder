<?php

namespace App\Rules;

use Closure;
use DOMAttr;
use DOMDocument;
use DOMDocumentType;
use DOMElement;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Server-side guard for SVG uploads: SVG is XML and can carry scripts.
 *
 * Only files that look like SVG are inspected; other types are left to the mime rules of the upload field.
 * Rejected: unparsable XML, a non-svg root, entity declarations, script-like elements, on* event attributes,
 * javascript: values, external or data: href/xlink:href (only "#fragment" is allowed) and external CSS.
 */
class SafeSvg implements ValidationRule
{
    private const MAX_BYTES = 2_097_152;

    private const STANDARD_PUBLIC_IDS = [
        '-//W3C//DTD SVG 1.1//EN',
        '-//W3C//DTD SVG 1.0//EN',
        '-//W3C//DTD SVG 1.1 Basic//EN',
        '-//W3C//DTD SVG 1.1 Tiny//EN',
    ];

    private const FORBIDDEN_ELEMENTS = ['script', 'foreignobject', 'iframe', 'embed', 'object'];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            return;
        }

        $contents = @file_get_contents($value->getRealPath(), false, null, 0, self::MAX_BYTES + 1);

        if ($contents === false) {
            $fail(':attribute dosyası okunamadı.');

            return;
        }

        if (! $this->looksLikeSvg($value, $contents)) {
            return;
        }

        if (strlen($contents) > self::MAX_BYTES || ! $this->isSafe($contents)) {
            $fail(':attribute güvenli olmayan veya geçersiz bir SVG dosyası.');
        }
    }

    private function looksLikeSvg(UploadedFile $file, string $contents): bool
    {
        return strtolower((string) $file->getClientOriginalExtension()) === 'svg'
            || $file->getMimeType() === 'image/svg+xml'
            || stripos($contents, '<svg') !== false
            || $this->hasNonUtf8Marker($contents);
    }

    /**
     * UTF-16/32 byte order marks or NUL bytes mean the markup is hidden from byte-level checks.
     */
    private function hasNonUtf8Marker(string $contents): bool
    {
        return str_starts_with($contents, "\xFF\xFE")
            || str_starts_with($contents, "\xFE\xFF")
            || str_starts_with($contents, "\x00\x00\xFE\xFF");
    }

    private function isSafe(string $contents): bool
    {
        // Only UTF-8 is accepted: a UTF-16/32 file would hide its markup from every byte-level check.
        if (str_contains($contents, "\0") || $this->hasNonUtf8Marker($contents)) {
            return false;
        }

        $previous = libxml_use_internal_errors(true);

        try {
            $document = new DOMDocument;

            if (! $document->loadXML($contents, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR)) {
                return false;
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        // Only the standard W3C SVG public DOCTYPEs (e.g. Illustrator exports) without an internal subset are allowed:
        // internal entities can expand into elements the walk below never sees. The system id is never loaded (LIBXML_NONET).
        if ($document->doctype !== null && ! $this->isStandardDoctype($document->doctype)) {
            return false;
        }

        $root = $document->documentElement;

        if (! $root instanceof DOMElement || strtolower($root->localName) !== 'svg') {
            return false;
        }

        foreach ($document->getElementsByTagName('*') as $element) {
            if (! $this->isSafeElement($element)) {
                return false;
            }
        }

        return true;
    }

    private function isStandardDoctype(DOMDocumentType $doctype): bool
    {
        return $doctype->name === 'svg'
            && ($doctype->internalSubset === null || trim($doctype->internalSubset) === '')
            && in_array($doctype->publicId, self::STANDARD_PUBLIC_IDS, true);
    }

    private function isSafeElement(DOMElement $element): bool
    {
        $name = strtolower($element->localName);

        if (in_array($name, self::FORBIDDEN_ELEMENTS, true)) {
            return false;
        }

        // CSS can pull in external resources.
        if ($name === 'style' && (str_contains($element->textContent, '\\') || ! $this->isSafeCss($element->textContent))) {
            return false;
        }

        // Animation elements can rewrite an href or an event handler at runtime.
        if (in_array($name, ['animate', 'set', 'animatetransform', 'animatemotion'], true)) {
            $target = strtolower((string) $element->getAttribute('attributeName'));

            if ($target === 'href' || str_ends_with($target, ':href') || str_starts_with($target, 'on')) {
                return false;
            }
        }

        foreach ($element->attributes as $attribute) {
            if (! $this->isSafeAttribute($attribute)) {
                return false;
            }
        }

        return true;
    }

    private function isSafeAttribute(DOMAttr $attribute): bool
    {
        $name = strtolower($attribute->localName);
        $value = $attribute->value;

        if (str_starts_with($name, 'on')) {
            return false;
        }

        // Strip whitespace and control characters browsers ignore inside a scheme ("java\tscript:").
        $compact = strtolower((string) preg_replace('/[\x00-\x20]+/', '', $value));

        if (str_contains($compact, 'javascript:') || str_contains($compact, 'vbscript:')) {
            return false;
        }

        if ($name === 'href' && ! str_starts_with(trim($value), '#')) {
            return false;
        }

        // CSS escapes ("@\69mport", "\75rl(") would slip past the keyword checks below.
        if ($name === 'style' && str_contains($value, '\\')) {
            return false;
        }

        return $this->isSafeCss($value);
    }

    private function isSafeCss(string $css): bool
    {
        $compact = strtolower((string) preg_replace('/\s+/', '', $css));

        if (str_contains($compact, '@import') || str_contains($compact, 'expression(')) {
            return false;
        }

        // Every url(...) must point at a fragment inside the file.
        if (preg_match_all('/url\((["\']?)(.*?)\1\)/', $compact, $matches) > 0) {
            foreach ($matches[2] as $target) {
                if (! str_starts_with($target, '#')) {
                    return false;
                }
            }
        }

        return true;
    }
}
