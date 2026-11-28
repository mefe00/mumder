<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;

/**
 * SEO title, description and OG image with automatic fallbacks.
 *
 * @mixin Model
 */
trait HasSeo
{
    private const SEO_DESCRIPTION_LENGTH = 160;

    public function seoTitle(): string
    {
        $title = $this->getAttribute('seo_title')
            ?: $this->getAttribute('title')
            ?: $this->getAttribute('name');

        return trim((string) $title);
    }

    public function seoDescription(): string
    {
        $explicit = trim((string) $this->getAttribute('seo_description'));

        if ($explicit !== '') {
            return $explicit;
        }

        $html = (string) $this->seoDescriptionSource();
        // Block-level tags separate words; inline tags (<b>, <em>, <a>...) must not split one.
        $html = preg_replace('/<\/?(?:address|article|aside|blockquote|br|dd|details|div|dl|dt|figcaption|figure|footer|h[1-6]|header|hr|li|main|nav|ol|p|pre|section|summary|table|tbody|td|tfoot|th|thead|tr|ul)\b[^>]*>/i', ' ', $html) ?? '';
        $text = html_entity_decode(preg_replace('/<[^>]*>/', '', $html) ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');

        if (mb_strlen($text) <= self::SEO_DESCRIPTION_LENGTH) {
            return $text;
        }

        return rtrim(mb_substr($text, 0, self::SEO_DESCRIPTION_LENGTH - 1)).'…';
    }

    public function ogImageUrl(): ?string
    {
        $url = method_exists($this, 'getFirstMediaUrl') ? $this->getFirstMediaUrl('og_image') : '';

        if ($url === '' && method_exists($this, 'coverUrl')) {
            $url = (string) $this->coverUrl();
        }

        return $url === '' ? null : $url;
    }

    /**
     * Text the description falls back to; override on models whose body lives elsewhere.
     */
    protected function seoDescriptionSource(): ?string
    {
        $body = $this->getAttribute('body');

        return is_string($body) ? $body : null;
    }
}
