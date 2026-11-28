<?php

namespace App\Models;

use App\Casts\CleanHtml;
use App\Enums\ProjectStatus;
use App\Models\Concerns\HasCoverImage;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasUniqueSlug;
use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\Sortable;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;

/**
 * An association project. Not a publishable content type: the trash is used to hide one.
 *
 * @property ProjectStatus $status
 */
class Project extends Model implements HasMedia
{
    /** @use HasFactory<ProjectFactory> */
    use HasCoverImage, HasFactory, HasSeo, HasUniqueSlug, LogsChanges, SoftDeletes, Sortable;

    protected $fillable = [
        'name', 'slug', 'summary', 'body', 'status',
        'cover_alt', 'cover_focal_x', 'cover_focal_y',
        'sort_order', 'seo_title', 'seo_description',
    ];

    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'body' => CleanHtml::class,
            'sort_order' => 'integer',
        ];
    }

    public function slugSource(): string
    {
        return 'name';
    }

    protected function seoDescriptionSource(): ?string
    {
        return filled($this->summary) ? $this->summary : $this->body;
    }
}
