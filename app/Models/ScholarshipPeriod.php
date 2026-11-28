<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use Database\Factories\ScholarshipPeriodFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Application window of a scholarship round. Windows never overlap and close exclusively:
 * a period is open while opens_at <= now < closes_at.
 *
 * @property int $id
 * @property string $title
 * @property Carbon $opens_at
 * @property Carbon $closes_at
 */
class ScholarshipPeriod extends Model
{
    /** @use HasFactory<ScholarshipPeriodFactory> */
    use HasFactory, LogsChanges;

    protected $fillable = ['title', 'opens_at', 'closes_at'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'opens_at' => 'datetime',
            'closes_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $period): void {
            // Only when the window itself changes: renaming an old period must keep working.
            if ($period->exists && ! $period->isDirty(['opens_at', 'closes_at'])) {
                return;
            }

            if ($period->closes_at->lte($period->opens_at)) {
                throw ValidationException::withMessages(['closes_at' => 'Kapanış tarihi açılış tarihinden sonra olmalı.']);
            }

            if (self::overlapping($period->opens_at, $period->closes_at, $period->exists ? $period->getKey() : null)->exists()) {
                throw ValidationException::withMessages(['closes_at' => 'Bu tarih aralığı başka bir burs dönemiyle çakışıyor.']);
            }
        });

        static::deleting(function (self $period): void {
            if ($period->applications()->exists()) {
                throw ValidationException::withMessages(['id' => 'Başvurusu olan burs dönemi silinemez.']);
            }
        });
    }

    /**
     * Periods whose window intersects [$opensAt, $closesAt), the one being edited excluded.
     *
     * @return Builder<static>
     */
    public static function overlapping(Carbon $opensAt, Carbon $closesAt, int|string|null $ignoreId = null): Builder
    {
        return static::query()
            ->where('opens_at', '<', $closesAt)
            ->where('closes_at', '>', $opensAt)
            ->when($ignoreId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreId));
    }

    public static function current(): ?self
    {
        return static::query()
            ->where('opens_at', '<=', now())
            ->where('closes_at', '>', now())
            ->first();
    }

    public function isOpen(): bool
    {
        return $this->opens_at->lte(now()) && $this->closes_at->gt(now());
    }

    /**
     * @return HasMany<ScholarshipApplication, $this>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(ScholarshipApplication::class);
    }
}
