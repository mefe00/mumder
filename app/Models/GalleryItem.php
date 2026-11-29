<?php

namespace App\Models;

use App\Models\Concerns\HasResponsiveImages;
use App\Models\Concerns\Sortable;
use Database\Factories\GalleryItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class GalleryItem extends Model implements HasMedia
{
    /** @use HasFactory<GalleryItemFactory> */
    use HasFactory, HasResponsiveImages, InteractsWithMedia, Sortable;

    protected $fillable = ['alt', 'caption', 'image_focal_x', 'image_focal_y', 'sort_order'];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('image')->useDisk('public')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->registerResponsiveConversions('image');
    }

    /**
     * WebP conversion URL, or the original while the conversion is not generated yet.
     */
    public function imageUrl(string $conversion = '960'): ?string
    {
        return $this->responsiveImageUrl('image', $conversion);
    }

    /**
     * @return BelongsTo<Gallery, $this>
     */
    public function gallery(): BelongsTo
    {
        return $this->belongsTo(Gallery::class);
    }
}
