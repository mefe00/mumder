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

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('og_image')->singleFile();
    }

    /**
     * @return HasMany<GalleryItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(GalleryItem::class)->ordered();
    }

    /**
     * Image of the first item (by sort order), or null for an empty gallery.
     */
    public function coverUrl(string $conversion = '960'): ?string
    {
        $first = $this->relationLoaded('items') ? $this->items->first() : $this->items()->first();

        return $first?->imageUrl($conversion);
    }

    public function previewUrl(): string
    {
        return PreviewController::urlFor($this);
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
