<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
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
    use HasResponsiveImages, InteractsWithMedia;

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover')->useDisk('public')->singleFile();
        $this->addMediaCollection('og_image')->useDisk('public')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->registerResponsiveConversions('cover');
    }

    public function coverUrl(string $conversion = '960'): ?string
    {
        return $this->responsiveImageUrl('cover', $conversion);
    }

    public function coverSrcset(): ?string
    {
        return $this->responsiveSrcset('cover');
    }
}
