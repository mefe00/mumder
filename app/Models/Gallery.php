<?php

namespace App\Models;

use App\Http\Controllers\PreviewController;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasUniqueSlug;
use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\Publishable;
use App\Models\Contracts\Previewable;
use Database\Factories\GalleryFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * Photo gallery. Its cover is the first item's image; `og_image` is the optional sharing image.
 */
class Gallery extends Model implements HasMedia, Previewable
{
    /** @use HasFactory<GalleryFactory> */
    use HasFactory, HasSeo, HasUniqueSlug, InteractsWithMedia, LogsChanges, Publishable, SoftDeletes;

    protected $fillable = [
        'title', 'slug', 'description',
        'status', 'published_at', 'seo_title', 'seo_description',
    ];

    protected static function booted(): void
    {
        // The gallery_items rows (and their media) would otherwise only vanish through the DB
        // cascade, which leaves the image files orphaned on disk.
        static::forceDeleting(function (self $gallery): void {
            $gallery->items()->get()->each->delete();
        });
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('og_image')->useDisk('public')->singleFile();
    }

    /**
     * @return HasMany<GalleryItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(GalleryItem::class)->ordered();
    }

    /**
     * The first item (by sort order, then id) alone: eager-load it with "coverItem.media" on a list so that the cover
     * of every card costs no query of its own and the other items are not loaded.
     *
     * @return HasOne<GalleryItem, $this>
     */
    public function coverItem(): HasOne
    {
        return $this->hasOne(GalleryItem::class)->ofMany(['sort_order' => 'min', 'id' => 'min']);
    }

    /**
     * Image of the first item (by sort order), or null for an empty gallery.
     */
    public function coverUrl(string $conversion = '960'): ?string
    {
        return $this->firstItem()?->imageUrl($conversion);
    }

    /**
     * Width divided by height of the first item's image; null for an empty gallery or an unknown size.
     */
    public function coverRatio(): ?float
    {
        return $this->firstItem()?->imageRatio('image');
    }

    /**
     * True when the cover (first item's image) is a poster (portrait or near-square).
     */
    public function coverIsPoster(): bool
    {
        return $this->firstItem()?->imageIsPoster('image') ?? false;
    }

    /**
     * Three-state poster information of the cover: null for an empty gallery or an unknown size.
     */
    public function coverPoster(): ?bool
    {
        return $this->firstItem()?->imagePoster('image');
    }

    private function firstItem(): ?GalleryItem
    {
        return match (true) {
            $this->relationLoaded('items') => $this->items->first(),
            $this->relationLoaded('coverItem') => $this->coverItem,
            default => $this->items()->first(),
        };
    }

    /**
     * A gallery has no cover collection: its first item's original image stands in.
     */
    protected function ogFallbackImageUrl(): ?string
    {
        return $this->items()->first()?->getFirstMediaUrl('image');
    }

    public function previewUrl(): string
    {
        return PreviewController::urlFor($this);
    }

    /**
     * Public address (site-relative).
     */
    public function url(): string
    {
        return route('galeri.show', ['slug' => $this->slug], absolute: false);
    }

    /**
     * Preview and SEO read `body`; a gallery only has a plain-text description.
     *
     * @return Attribute<string, never>
     */
    protected function body(): Attribute
    {
        return Attribute::get(fn (): string => filled($this->description)
            ? '<p>'.nl2br(e((string) $this->description), false).'</p>'
            : '');
    }

    protected function seoDescriptionSource(): ?string
    {
        return $this->description;
    }
}
