<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * WebP conversions (480/960/1440, Fit::Max) and URL helpers shared by every image collection.
 *
 * A conversion that is not generated yet (still queued) never produces a broken image:
 * the original file is served until it exists.
 *
 * The model must implement Spatie\MediaLibrary\HasMedia (and use InteractsWithMedia).
 *
 * @mixin Model
 * @mixin HasMedia
 */
trait HasResponsiveImages
{
    /** @var list<int> */
    public const RESPONSIVE_WIDTHS = [480, 960, 1440];

    /**
     * Call from registerMediaConversions() once per image collection.
     */
    protected function registerResponsiveConversions(string $collection): void
    {
        foreach (self::RESPONSIVE_WIDTHS as $width) {
            $this->addMediaConversion((string) $width)
                ->performOnCollections($collection)
                ->fit(Fit::Max, $width, 10000)
                ->format('webp');
        }
    }

    /**
     * WebP conversion URL, the original while the conversion is not generated yet, null without media.
     */
    public function responsiveImageUrl(string $collection, string $conversion = '960'): ?string
    {
        $media = $this->getFirstMedia($collection);

        if (! $media instanceof Media) {
            return null;
        }

        return $media->hasGeneratedConversion($conversion)
            ? $media->getUrl($conversion)
            : $media->getUrl();
    }

    /**
     * "url 480w, url 960w, ..." with the already generated widths only; null when none is generated.
     */
    public function responsiveSrcset(string $collection): ?string
    {
        $media = $this->getFirstMedia($collection);

        if (! $media instanceof Media) {
            return null;
        }

        $sources = [];

        foreach (self::RESPONSIVE_WIDTHS as $width) {
            if ($media->hasGeneratedConversion((string) $width)) {
                $sources[] = $media->getUrl((string) $width).' '.$width.'w';
            }
        }

        return $sources === [] ? null : implode(', ', $sources);
    }
}
