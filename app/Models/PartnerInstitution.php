<?php

namespace App\Models;

use App\Casts\SafeUrlCast;
use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\Sortable;
use Database\Factories\PartnerInstitutionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Institution that offers a benefit to association members.
 *
 * @property int $id
 * @property string $name
 * @property string|null $category
 * @property string|null $benefit
 * @property string|null $url
 * @property Carbon|null $valid_until
 */
class PartnerInstitution extends Model implements HasMedia
{
    /** @use HasFactory<PartnerInstitutionFactory> */
    use HasFactory, InteractsWithMedia, LogsChanges, SoftDeletes, Sortable;

    /** @var list<int> */
    public const LOGO_WIDTHS = [480, 960, 1440];

    /** SVG is deliberately not accepted: it can carry scripts. */
    public const LOGO_MIME_TYPES = ['image/png', 'image/jpeg', 'image/webp'];

    protected $fillable = [
        'name', 'logo_alt', 'logo_focal_x', 'logo_focal_y', 'category', 'benefit', 'url', 'valid_until', 'sort_order',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'url' => SafeUrlCast::class,
            'valid_until' => 'date',
            'logo_focal_x' => 'integer',
            'logo_focal_y' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('logo')
            ->singleFile()
            ->acceptsMimeTypes(self::LOGO_MIME_TYPES);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        foreach (self::LOGO_WIDTHS as $width) {
            $this->addMediaConversion((string) $width)
                ->performOnCollections('logo')
                ->fit(Fit::Max, $width, 10000)
                ->format('webp');
        }
    }

    /**
     * WebP conversion URL, or the original while the conversion is not generated yet.
     */
    public function logoUrl(string $conversion = '960'): ?string
    {
        $media = $this->getFirstMedia('logo');

        if ($media === null) {
            return null;
        }

        return $media->hasGeneratedConversion($conversion)
            ? $media->getUrl($conversion)
            : $media->getUrl();
    }

    /**
     * No end date, or an end date of today or later (app timezone).
     *
     * @param  Builder<static>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $column = $this->qualifyColumn('valid_until');

        $query->where(fn (Builder $query) => $query
            ->whereNull($column)
            ->orWhere($column, '>=', today()->toDateString()));
    }

    /**
     * The exact opposite of scopeActive().
     *
     * @param  Builder<static>  $query
     */
    public function scopeExpired(Builder $query): void
    {
        $query->where($this->qualifyColumn('valid_until'), '<', today()->toDateString());
    }

    public function isExpired(): bool
    {
        return $this->valid_until !== null && $this->valid_until->toDateString() < today()->toDateString();
    }

    /**
     * Distinct categories already in use, for form suggestions and filters.
     *
     * @return array<int, string>
     */
    public static function categories(): array
    {
        return static::query()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->all();
    }
}
