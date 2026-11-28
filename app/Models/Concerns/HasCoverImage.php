<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Single cover image with WebP conversions, plus a single social-sharing image.
 *
 * The model must also implement Spatie\MediaLibrary\HasMedia.
 *
 * @mixin Model
 */
trait HasCoverImage
{
    use InteractsWithMedia;

    /** @var list<int> */
    public const COVER_WIDTHS = [480, 960, 1440];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover')->singleFile();
        $this->addMediaCollection('og_image')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        foreach (self::COVER_WIDTHS as $width) {
            $this->addMediaConversion((string) $width)
                ->performOnCollections('cover')
                ->fit(Fit::Max, $width, 10000)
                ->format('webp');
        }
    }

    public function coverUrl(string $conversion = '960'): ?string
    {
        $media = $this->getFirstMedia('cover');

        if ($media === null) {
            return null;
        }

        return $media->hasGeneratedConversion($conversion)
            ? $media->getUrl($conversion)
            : $media->getUrl();
    }
}
