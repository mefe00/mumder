<?php

namespace App\Models;

use App\Casts\CleanHtml;
use App\Http\Controllers\PreviewController;
use App\Models\Concerns\HasCoverImage;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasUniqueSlug;
use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\Publishable;
use App\Models\Contracts\Previewable;
use Database\Factories\AlumniStoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;

/**
 * Success story written about an alumnus.
 *
 * @property int $id
 * @property int $alumni_id
 * @property string $title
 * @property string $slug
 * @property string $body
 * @property-read Alumnus $alumnus
 */
class AlumniStory extends Model implements HasMedia, Previewable
{
    /** @use HasFactory<AlumniStoryFactory> */
    use HasCoverImage, HasFactory, HasSeo, HasUniqueSlug, LogsChanges, Publishable, SoftDeletes;

    protected $fillable = [
        'alumni_id', 'title', 'slug', 'excerpt', 'body',
        'cover_alt', 'cover_focal_x', 'cover_focal_y',
        'status', 'published_at', 'seo_title', 'seo_description',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'body' => CleanHtml::class,
            'cover_focal_x' => 'integer',
            'cover_focal_y' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Alumnus, $this>
     */
    public function alumnus(): BelongsTo
    {
        return $this->belongsTo(Alumnus::class, 'alumni_id')->withTrashed();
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
        return route('mezun-hikayeleri.show', ['slug' => $this->slug], absolute: false);
    }

    protected function seoDescriptionSource(): ?string
    {
        return filled($this->excerpt) ? $this->excerpt : $this->body;
    }
}
