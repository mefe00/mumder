<?php

namespace App\Models;

use App\Casts\SafeUrlCast;
use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\Sortable;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * "Neler Sunuyoruz" card shown on the home page.
 *
 * @property int $id
 * @property string $title
 * @property string $description
 * @property string|null $link
 */
class Service extends Model implements HasMedia
{
    /** @use HasFactory<ServiceFactory> */
    use HasFactory, InteractsWithMedia, LogsChanges, SoftDeletes, Sortable;

    /** @var list<int> */
    public const IMAGE_WIDTHS = [480, 960, 1440];

    protected $fillable = ['title', 'description', 'image_alt', 'image_focal_x', 'image_focal_y', 'link'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'link' => SafeUrlCast::class,
            'image_focal_x' => 'integer',
            'image_focal_y' => 'integer',
        ];
    }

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
}
