<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Manual ordering through an integer `sort_order` column.
 *
 * @mixin Model
 */
trait Sortable
{
    public static function bootSortable(): void
    {
        static::creating(function (Model $model): void {
            if ($model->getAttribute('sort_order') === null) {
                $model->setAttribute('sort_order', (int) static::withoutGlobalScopes()->max('sort_order') + 1);
            }
        });
    }

    /**
     * @param  Builder<static>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy($this->qualifyColumn('sort_order'))->orderBy($this->qualifyColumn($this->getKeyName()));
    }
}
