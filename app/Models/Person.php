<?php

namespace App\Models;

use App\Casts\CleanHtml;
use App\Casts\SafeUrlCast;
use App\Models\Concerns\HasResponsiveImages;
use App\Models\Concerns\HasUniqueSlug;
use App\Models\Concerns\LogsChanges;
use Database\Factories\PersonFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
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
    use HasFactory, HasResponsiveImages, HasUniqueSlug, InteractsWithMedia, LogsChanges, SoftDeletes;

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
        $this->addMediaCollection('photo')->useDisk('public')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->registerResponsiveConversions('photo');
    }

    /**
     * WebP conversion URL, or the original while the conversion is not generated yet.
     */
    public function photoUrl(string $conversion = '960'): ?string
    {
        return $this->responsiveImageUrl('photo', $conversion);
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
