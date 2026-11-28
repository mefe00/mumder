<?php

namespace App\Models;

use App\Casts\CleanHtml;
use App\Casts\SafeUrlCast;
use App\Models\Concerns\HasUniqueSlug;
use App\Models\Concerns\LogsChanges;
use Database\Factories\PersonFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property bool $is_founder
 */
class Person extends Model implements HasMedia
{
    /** @use HasFactory<PersonFactory> */
    use HasFactory, HasUniqueSlug, InteractsWithMedia, LogsChanges, SoftDeletes;

    /** @var list<int> */
    public const PHOTO_WIDTHS = [480, 960, 1440];

    protected $table = 'people';

    protected $fillable = [
        'name', 'slug', 'title', 'photo_alt', 'photo_focal_x', 'photo_focal_y', 'bio',
        'linkedin_url', 'x_url', 'instagram_url', 'facebook_url', 'is_founder',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'bio' => CleanHtml::class,
            'linkedin_url' => SafeUrlCast::class,
            'x_url' => SafeUrlCast::class,
            'instagram_url' => SafeUrlCast::class,
            'facebook_url' => SafeUrlCast::class,
            'is_founder' => 'boolean',
            'photo_focal_x' => 'integer',
            'photo_focal_y' => 'integer',
        ];
    }

    public function slugSource(): string
    {
        return 'name';
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('photo')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        foreach (self::PHOTO_WIDTHS as $width) {
            $this->addMediaConversion((string) $width)
                ->performOnCollections('photo')
                ->fit(Fit::Max, $width, 10000)
                ->format('webp');
        }
    }

    /**
     * Same rule as a cover: the WebP conversion, or the original while it is not generated yet.
     */
    public function photoUrl(string $conversion = '960'): ?string
    {
        $media = $this->getFirstMedia('photo');

        if ($media === null) {
            return null;
        }

        return $media->hasGeneratedConversion($conversion)
            ? $media->getUrl($conversion)
            : $media->getUrl();
    }

    /**
     * @return HasMany<BoardMember, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(BoardMember::class);
    }

    /**
     * @return HasMany<Representative, $this>
     */
    public function representatives(): HasMany
    {
        return $this->hasMany(Representative::class);
    }

    /**
     * @return HasOne<Alumnus, $this>
     */
    public function alumnus(): HasOne
    {
        return $this->hasOne(Alumnus::class);
    }

    /**
     * @param  Builder<static>  $query
     */
    public function scopeFounders(Builder $query): void
    {
        $query->where($this->qualifyColumn('is_founder'), true);
    }

    /**
     * Whether the person is still referenced by a membership, a representation or an alumni record
     * (trashed alumni and representations count: they still hold the foreign key).
     */
    public function isReferenced(): bool
    {
        return $this->memberships()->exists()
            || $this->representatives()->withTrashed()->exists()
            || $this->alumnus()->withTrashed()->exists();
    }
}
