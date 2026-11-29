<?php

namespace App\Models;

use App\Models\Concerns\HasCoverImage;
use App\Models\Concerns\LogsChanges;
use Database\Factories\NewsletterFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;

/**
 * Newsletter issue: a PDF file plus an optional cover image.
 *
 * @property int $id
 * @property string $title
 * @property Carbon $issue_date
 */
class Newsletter extends Model implements HasMedia
{
    use HasCoverImage {
        registerMediaCollections as registerCoverCollections;
    }

    /** @use HasFactory<NewsletterFactory> */
    use HasFactory;

    use LogsChanges;
    use SoftDeletes;

    public const PDF_MIME_TYPES = ['application/pdf'];

    /** Maximum PDF size in kilobytes (20 MB). */
    public const PDF_MAX_KB = 20480;

    protected $fillable = ['title', 'issue_date', 'cover_alt', 'cover_focal_x', 'cover_focal_y'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'cover_focal_x' => 'integer',
            'cover_focal_y' => 'integer',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->registerCoverCollections();

        $this->addMediaCollection('pdf')
            ->useDisk('public')
            ->singleFile()
            ->acceptsMimeTypes(self::PDF_MIME_TYPES);
    }

    public function pdfUrl(): ?string
    {
        return $this->getFirstMediaUrl('pdf') ?: null;
    }
}
