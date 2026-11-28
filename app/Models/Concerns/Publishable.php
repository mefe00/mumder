<?php

namespace App\Models\Concerns;

use App\Enums\PublishStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Draft / scheduled / published lifecycle driven by `status` and `published_at`.
 *
 * @mixin Model
 */
trait Publishable
{
    public static function bootPublishable(): void
    {
        static::saving(function (Model $model): void {
            /** @var static $model */
            if ($model->getAttribute('status') === PublishStatus::Published && $model->getAttribute('published_at') === null) {
                $model->setAttribute('published_at', now());
            }
        });
    }

    public function initializePublishable(): void
    {
        $this->mergeCasts([
            'status' => PublishStatus::class,
            'published_at' => 'datetime',
        ]);

        if (! array_key_exists('status', $this->attributes)) {
            $this->attributes['status'] = PublishStatus::Draft->value;
        }
    }

    /**
     * Published records whose publication date has arrived.
     *
     * @param  Builder<static>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where($this->qualifyColumn('status'), PublishStatus::Published->value)
            ->where($this->qualifyColumn('published_at'), '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->publishState() === 'published';
    }

    public function isScheduled(): bool
    {
        return $this->publishState() === 'scheduled';
    }

    /**
     * @return 'draft'|'scheduled'|'published'
     */
    public function publishState(): string
    {
        if ($this->getAttribute('status') !== PublishStatus::Published) {
            return 'draft';
        }

        $publishedAt = $this->getAttribute('published_at');

        // The saving hook stamps published_at, so a published record without a date
        // (raw/bulk writes) is not live; the published() scope excludes it as well.
        if ($publishedAt === null) {
            return 'draft';
        }

        return $publishedAt->isFuture() ? 'scheduled' : 'published';
    }
}
