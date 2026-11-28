<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/**
 * Sanitizes rich text coming from the panel editor before it is stored or rendered.
 */
final class RichText
{
    /** @var list<string> */
    private const ELEMENTS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'ul', 'ol', 'li', 'h2', 'h3', 'h4',
        'blockquote', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'hr',
    ];

    /** @var list<string> */
    private const DROPPED_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'template', 'noscript'];

    private static ?HtmlSanitizer $sanitizer = null;

    public static function clean(?string $html): string
    {
        $html = trim((string) $html);

        if ($html === '') {
            return '';
        }

        $clean = self::sanitizer()->sanitize($html);

        // Links that open a new tab must not leak window.opener.
        return preg_replace_callback(
            '/<a\b[^>]*\btarget="_blank"[^>]*>/',
            static fn (array $m): string => str_contains($m[0], ' rel=') ? $m[0] : substr($m[0], 0, -1).' rel="noopener noreferrer">',
            $clean,
        ) ?? $clean;
    }

    private static function sanitizer(): HtmlSanitizer
    {
        if (self::$sanitizer instanceof HtmlSanitizer) {
            return self::$sanitizer;
        }

        $config = (new HtmlSanitizerConfig)
            ->allowLinkSchemes(SafeUrl::SCHEMES)
            ->allowRelativeLinks(false)
            ->withMaxInputLength(2_000_000)
            ->withAttributeSanitizer(new class implements AttributeSanitizerInterface
            {
                public function getSupportedElements(): array
                {
                    return ['a'];
                }

                public function getSupportedAttributes(): array
                {
                    return ['target'];
                }

                public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
                {
                    return $value === '_blank' ? $value : null;
                }
            });

        foreach (self::ELEMENTS as $element) {
            $config = $config->allowElement($element);
        }

        $config = $config->allowElement('a', ['href', 'target']);

        foreach (self::DROPPED_WITH_CONTENT as $element) {
            $config = $config->dropElement($element);
        }

        return self::$sanitizer = new HtmlSanitizer($config);
    }
}
