<?php

namespace App\Models\Concerns;

use App\Settings\SeoSettings;
use App\Support\PlainText;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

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

        return PlainText::limit(
            PlainText::fromHtml($this->seoDescriptionSource()),
            self::SEO_DESCRIPTION_LENGTH,
        );
    }

    /**
     * Sharing image: the SEO og_image original, else ogFallbackImageUrl(), else the site-wide default.
     * Originals only: crawlers do not reliably render WebP conversions.
     */
    public function ogImageUrl(): ?string
    {
        $url = method_exists($this, 'getFirstMediaUrl') ? $this->getFirstMediaUrl('og_image') : '';

        if ($url === '') {
            $url = (string) $this->ogFallbackImageUrl();
        }

        if ($url !== '') {
            return $url;
        }

        $default = app(SeoSettings::class)->default_og_image_path;

        return filled($default) ? Storage::disk('public')->url($default) : null;
    }

    /**
     * Original (never a WebP conversion) image used when there is no SEO og_image; the cover by default.
     */
    protected function ogFallbackImageUrl(): ?string
    {
        return method_exists($this, 'getFirstMediaUrl') ? $this->getFirstMediaUrl('cover') : null;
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
