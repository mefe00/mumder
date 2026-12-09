<?php

namespace App\Models;

use App\Casts\CleanHtml;
use App\Casts\SafeUrlCast;
use App\Enums\PostType;
use App\Http\Controllers\PreviewController;
use App\Models\Concerns\HasCoverImage;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasUniqueSlug;
use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\Publishable;
use App\Models\Contracts\Previewable;
use App\Support\PlainText;
use App\Support\SafeUrl;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;

/**
 * News item or announcement.
 *
 * `possible_duplicate_of_id` is filled by the news import (Phase 3) and is
 * deliberately not mass assignable.
 */
class Post extends Model implements HasMedia, Previewable
{
    /** @use HasFactory<PostFactory> */
    use HasCoverImage, HasFactory, HasSeo, HasUniqueSlug, LogsChanges, Publishable, SoftDeletes;

    protected $fillable = [
        'type', 'title', 'slug', 'excerpt', 'body',
        'cover_alt', 'cover_focal_x', 'cover_focal_y',
        'gallery_id', 'is_featured', 'featured_until', 'source_url',
        'status', 'published_at', 'seo_title', 'seo_description',
    ];

    protected function casts(): array
    {
        return [
            'type' => PostType::class,
            'body' => CleanHtml::class.':images',
            'is_featured' => 'boolean',
            'featured_until' => 'datetime',
            'source_url' => SafeUrlCast::class,
        ];
    }

    /**
     * Published, flagged as featured, and not past the featured_until date.
     *
     * @param  Builder<static>  $query
     */
    public function scopeFeatured(Builder $query): void
    {
        $query->published()
            ->where($this->qualifyColumn('is_featured'), true)
            ->where(function (Builder $query): void {
                $query->whereNull($this->qualifyColumn('featured_until'))
                    ->orWhere($this->qualifyColumn('featured_until'), '>', now());
            });
    }

    /**
     * @return BelongsTo<Gallery, $this>
     */
    public function gallery(): BelongsTo
    {
        return $this->belongsTo(Gallery::class);
    }

    /**
     * @return BelongsTo<Post, $this>
     */
    public function possibleDuplicateOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'possible_duplicate_of_id');
    }

    public function previewUrl(): string
    {
        return PreviewController::urlFor($this);
    }

    /**
     * Plain-text summary for cards and lists: the excerpt, else the body; paragraphs separated by a space.
     */
    public function excerptText(int $length = 180): string
    {
        return PlainText::limit(PlainText::fromHtml($this->seoDescriptionSource()), $length);
    }

    /**
     * Public news address (site-relative).
     */
    public function url(): string
    {
        return route('haberler.show', ['slug' => $this->slug], absolute: false);
    }

    /**
     * The source link when it is an http(s) address, for the "Kaynağa Git" button; otherwise null.
     */
    public function safeSourceUrl(): ?string
    {
        $url = SafeUrl::clean($this->source_url);

        return $url !== null && preg_match('#^https?://#i', $url) === 1 ? $url : null;
    }

    protected function seoDescriptionSource(): ?string
    {
        return filled($this->excerpt) ? $this->excerpt : $this->body;
    }
}
