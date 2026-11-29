<?php

namespace App\Models;

use App\Enums\DocumentCategory;
use App\Models\Concerns\LogsChanges;
use Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * Downloadable corporate document (PDF or ZIP).
 *
 * @property int $id
 * @property DocumentCategory $category
 * @property string $title
 * @property int|null $year
 */
class Document extends Model implements HasMedia
{
    /** @use HasFactory<DocumentFactory> */
    use HasFactory, InteractsWithMedia, LogsChanges, SoftDeletes;

    public const FILE_MIME_TYPES = ['application/pdf', 'application/zip', 'application/x-zip-compressed'];

    /** Maximum file size in kilobytes (50 MB). */
    public const FILE_MAX_KB = 51200;

    protected $fillable = ['category', 'title', 'year'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'category' => DocumentCategory::class,
            'year' => 'integer',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('file')
            ->useDisk('public')
            ->singleFile()
            ->acceptsMimeTypes(self::FILE_MIME_TYPES);
    }

    public function fileUrl(): ?string
    {
        return $this->getFirstMediaUrl('file') ?: null;
    }

    /**
     * File type shown in lists: the extension of the attached file in upper case (PDF, ZIP).
     */
    public function fileType(): ?string
    {
        $media = $this->getFirstMedia('file');

        if ($media === null) {
            return null;
        }

        $extension = $media->extension !== '' ? $media->extension : match ($media->mime_type) {
            'application/pdf' => 'pdf',
            'application/zip', 'application/x-zip-compressed' => 'zip',
            default => '',
        };

        return $extension === '' ? null : strtoupper($extension);
    }
}
