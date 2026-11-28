<?php

namespace App\Support;

/**
 * URL allow-list: http, https, mailto, tel, plus site-relative paths when asked.
 */
final class SafeUrl
{
    public const SCHEMES = ['http', 'https', 'mailto', 'tel'];

    /**
     * Returns the trimmed URL when it is allowed, null otherwise.
     */
    public static function clean(?string $url, bool $allowRelative = false): ?string
    {
        $url = trim((string) $url);

        // Control characters, whitespace, quotes, angle brackets and backslashes
        // are never part of a URL we want to store or render.
        if ($url === '' || preg_match('/[\x00-\x1F\x7F\s<>"\'`\\\\]/u', $url) !== 0) {
            return null;
        }

        if (str_starts_with($url, '/')) {
            return $allowRelative && ! str_starts_with($url, '//') ? $url : null;
        }

        if (preg_match('/^([a-z][a-z0-9+.\-]*):/i', $url, $matches) !== 1) {
            return null;
        }

        $scheme = strtolower($matches[1]);

        if (! in_array($scheme, self::SCHEMES, true)) {
            return null;
        }

        if (in_array($scheme, ['http', 'https'], true)) {
            $host = parse_url($url, PHP_URL_HOST);

            if (! is_string($host) || $host === '') {
                return null;
            }
        }

        return $url;
    }
}
