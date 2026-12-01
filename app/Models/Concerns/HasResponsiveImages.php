<?php

namespace App\Models\Concerns;

use App\Support\MediaDimensions;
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
 * It also tells posters from photos: the pixel size of the first image of a collection is read from the media's
 * custom properties (measured once and saved when missing), so the front end can avoid laying a title over a poster.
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
     * Width/height below this counts as a poster: portrait and near-square images (flyers, posters, logos) carry
     * their own text and must not be cropped or covered. Landscape photos are wider than 1.2:1.
     */
    public const POSTER_MAX_RATIO = 1.2;

    /**
     * Width/height at or above this counts as a poster too: a very wide banner (a strip with its own text) is shown whole,
     * not cropped. Ordinary 16:9 (1.78) and 1.9:1 photos stay photos.
     */
    public const WIDE_MIN_RATIO = 2.0;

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

    /**
     * Width divided by height of the first image of the collection; null without media or when it cannot be measured.
     * The size is read from the media's custom properties; a missing size is measured once and saved.
     */
    public function imageRatio(string $collection): ?float
    {
        $media = $this->getFirstMedia($collection);

        if (! $media instanceof Media) {
            return null;
        }

        $size = MediaDimensions::stored($media);

        if ($size === null) {
            if (MediaDimensions::failed($media) || ! MediaDimensions::measureAndStore($media)) {
                return null;
            }

            $size = MediaDimensions::stored($media);
        }

        return $size === null ? null : $size[0] / $size[1];
    }

    /**
     * Poster: an image that must be shown whole, not cropped or covered. True for portrait and near-square flyers
     * (ratio below POSTER_MAX_RATIO) and for very wide banners (ratio of WIDE_MIN_RATIO or more); false for photos and unknown sizes.
     */
    public function imageIsPoster(string $collection): bool
    {
        $ratio = $this->imageRatio($collection);

        return $ratio !== null && ($ratio < self::POSTER_MAX_RATIO || $ratio >= self::WIDE_MIN_RATIO);
    }

    /**
     * Three-state poster information: null when there is no image or its size is unknown (the front end then shows
     * the image whole), else the result of imageIsPoster().
     */
    public function imagePoster(string $collection): ?bool
    {
        return $this->imageRatio($collection) === null ? null : $this->imageIsPoster($collection);
    }

    /**
     * Whether the first image of the collection is a cut-off upload (a flat grey lower part, see MediaDimensions).
     * A flag that was never recorded is measured once and saved; false without media or when it cannot be judged.
     */
    public function imageIsTruncated(string $collection): bool
    {
        $media = $this->getFirstMedia($collection);

        if (! $media instanceof Media) {
            return false;
        }

        $truncated = MediaDimensions::storedTruncated($media);

        if ($truncated === null) {
            if (MediaDimensions::failed($media) || ! MediaDimensions::storeTruncated($media)) {
                return false;
            }

            $truncated = MediaDimensions::storedTruncated($media);
        }

        return $truncated === true;
    }
}
