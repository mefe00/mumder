<?php

namespace App\Models;

use App\Casts\CleanHtml;
use App\Enums\FaqCategory;
use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\Sortable;
use Database\Factories\FaqFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Frequently asked question. Ordering is meaningful within a category.
 *
 * @property int $id
 * @property FaqCategory $category
 * @property string $question
 * @property string $answer
 * @property int $sort_order
 */
class Faq extends Model
{
    /** @use HasFactory<FaqFactory> */
    use HasFactory, LogsChanges, SoftDeletes, Sortable;

    protected $fillable = ['category', 'question', 'answer'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'category' => FaqCategory::class,
            'answer' => CleanHtml::class,
        ];
    }

    /**
     * @param  Builder<static>  $query
     */
    public function scopeInCategory(Builder $query, FaqCategory $category): void
    {
        $query->where($this->qualifyColumn('category'), $category->value);
    }
}
