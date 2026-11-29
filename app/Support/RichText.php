<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Reference\W3CReference;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/**
 * Sanitizes rich text coming from the panel editor before it is stored or rendered.
 *
 * Elements outside the allow-list are unwrapped (the tag goes, its text stays); only the
 * dangerous ones (script, style, iframe...) are removed together with their content.
 * A top-level heading (h1) is demoted to h2 because the page template owns the only h1.
 */
final class RichText
{
    /** @var list<string> */
    private const ELEMENTS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup', 'ul', 'ol', 'li', 'h2', 'h3', 'h4',
        'blockquote', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'hr',
    ];

    /** @var list<string> */
    private const DROPPED_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'template', 'noscript', 'svg', 'math', 'head', 'title'];

    /**
     * Block elements outside the allow-list. They are unwrapped, so a space is left after their
     * closing tag; otherwise "<div>a</div><div>b</div>" would become "ab".
     *
     * @var list<string>
     */
    private const SEPARATED_BLOCKS = [
        'div', 'section', 'article', 'header', 'footer', 'aside', 'figure', 'figcaption', 'address',
        'center', 'dt', 'dd', 'h5', 'h6',
    ];

    private static ?HtmlSanitizer $sanitizer = null;

    public static function clean(?string $html): string
    {
        $html = trim((string) $html);

        if ($html === '') {
            return '';
        }

        $html = preg_replace('/<(\/?)h1(?=[\s>\/])/i', '<$1h2', $html) ?? $html;

        $html = preg_replace('/<\/(?:'.implode('|', self::SEPARATED_BLOCKS).')\s*>/i', '$0 ', $html) ?? $html;

        $clean = trim(self::sanitizer()->sanitize($html));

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

        // Every known body element is unwrapped first (tag removed, text kept); the allow-list
        // and the dropped list below then take precedence. Head-only elements (style, title...)
        // and unknown elements keep the sanitizer default and are removed with their content.
        foreach (array_keys(W3CReference::BODY_ELEMENTS) as $element) {
            $config = $config->blockElement($element);
        }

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
