<?php

namespace App\Models;

use App\Models\Concerns\Sortable;
use Database\Factories\GalleryItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class GalleryItem extends Model implements HasMedia
{
    /** @use HasFactory<GalleryItemFactory> */
    use HasFactory, InteractsWithMedia, Sortable;

    /** @var list<int> */
    public const IMAGE_WIDTHS = [480, 960, 1440];

    protected $fillable = ['alt', 'caption', 'image_focal_x', 'image_focal_y', 'sort_order'];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('image')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        foreach (self::IMAGE_WIDTHS as $width) {
            $this->addMediaConversion((string) $width)
                ->performOnCollections('image')
                ->fit(Fit::Max, $width, 10000)
                ->format('webp');
        }
    }

    /**
     * WebP conversion URL, or the original while the conversion is not generated yet.
     */
    public function imageUrl(string $conversion = '960'): ?string
    {
        $media = $this->getFirstMedia('image');

        if ($media === null) {
            return null;
        }

        return $media->hasGeneratedConversion($conversion)
            ? $media->getUrl($conversion)
            : $media->getUrl();
    }

    /**
     * @return BelongsTo<Gallery, $this>
     */
    public function gallery(): BelongsTo
    {
        return $this->belongsTo(Gallery::class);
    }
}
