<?php

namespace App\Models;

use App\Casts\CleanHtml;
use App\Casts\SafeUrlCast;
use App\Http\Controllers\PreviewController;
use App\Models\Concerns\HasCoverImage;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasUniqueSlug;
use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\Publishable;
use App\Models\Contracts\Previewable;
use App\Support\SafeUrl;
use Carbon\CarbonInterface;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\HasMedia;

/**
 * An event. Whether it is "upcoming" or "past" is always derived from the clock
 * (an event is over once `ends_at`, or `starts_at` when there is no end, has passed);
 * nothing is ever moved by hand.
 *
 * `possible_duplicate_of_id` is filled by the import (Phase 3) and is
 * deliberately not mass assignable.
 *
 * @property CarbonInterface $starts_at
 * @property CarbonInterface|null $ends_at
 */
class Event extends Model implements HasMedia, Previewable
{
    /** @use HasFactory<EventFactory> */
    use HasCoverImage, HasFactory, HasSeo, HasUniqueSlug, LogsChanges, Publishable, SoftDeletes;

    protected $fillable = [
        'title', 'slug', 'summary', 'body',
        'starts_at', 'ends_at', 'location', 'map_url', 'registration_url',
        'cover_alt', 'cover_focal_x', 'cover_focal_y',
        'status', 'published_at', 'seo_title', 'seo_description',
    ];

    public const END_BEFORE_START_MESSAGE = 'Bitiş zamanı başlangıç zamanından önce olamaz.';

    protected static function booted(): void
    {
        static::saving(function (self $event): void {
            /** @var CarbonInterface|null $startsAt */
            $startsAt = $event->getAttribute('starts_at');

            if ($startsAt !== null && $event->ends_at !== null && $event->ends_at->lt($startsAt)) {
                throw ValidationException::withMessages(['ends_at' => self::END_BEFORE_START_MESSAGE]);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'body' => CleanHtml::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'map_url' => SafeUrlCast::class,
            'registration_url' => SafeUrlCast::class,
        ];
    }

    /**
     * Not over yet: `COALESCE(ends_at, starts_at)` is now or later. Includes ongoing events.
     *
     * @param  Builder<static>  $query
     */
    public function scopeNotEnded(Builder $query): void
    {
        $query->whereRaw('COALESCE('.$this->qualifyColumn('ends_at').', '.$this->qualifyColumn('starts_at').') >= ?', [now()]);
    }

    /**
     * Already over: `COALESCE(ends_at, starts_at)` is before now.
     *
     * @param  Builder<static>  $query
     */
    public function scopeEnded(Builder $query): void
    {
        $query->whereRaw('COALESCE('.$this->qualifyColumn('ends_at').', '.$this->qualifyColumn('starts_at').') < ?', [now()]);
    }

    /**
     * Published events that have not ended, soonest first.
     *
     * @param  Builder<static>  $query
     */
    public function scopeUpcoming(Builder $query): void
    {
        $query->published()->notEnded()->orderBy($this->qualifyColumn('starts_at'));
    }

    /**
     * Published events that have ended, most recent first.
     *
     * @param  Builder<static>  $query
     */
    public function scopePast(Builder $query): void
    {
        $query->published()->ended()->orderByDesc($this->qualifyColumn('starts_at'));
    }

    public function hasEnded(): bool
    {
        return ($this->ends_at ?? $this->starts_at)->lt(now());
    }

    /**
     * @return BelongsTo<Event, $this>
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
     * Public address (site-relative).
     */
    public function url(): string
    {
        return route('etkinlikler.show', ['slug' => $this->slug], absolute: false);
    }

    /**
     * The registration link when it is an http(s) address; otherwise null.
     */
    public function safeRegistrationUrl(): ?string
    {
        return self::httpUrl($this->registration_url);
    }

    /**
     * The map link when it is an http(s) address; otherwise null.
     */
    public function safeMapUrl(): ?string
    {
        return self::httpUrl($this->map_url);
    }

    private static function httpUrl(?string $value): ?string
    {
        $url = SafeUrl::clean($value);

        return $url !== null && preg_match('#^https?://#i', $url) === 1 ? $url : null;
    }

    protected function seoDescriptionSource(): ?string
    {
        return filled($this->summary) ? $this->summary : $this->body;
    }
}
