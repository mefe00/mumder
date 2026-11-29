<?php

namespace App\Models;

use App\Casts\CleanHtml;
use App\Enums\BoardType;
use App\Models\Concerns\HasUniqueSlug;
use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\Sortable;
use Database\Factories\BoardFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property BoardType $type
 * @property string $name
 * @property string $slug
 */
class Board extends Model
{
    /** @use HasFactory<BoardFactory> */
    use HasFactory, HasUniqueSlug, LogsChanges, SoftDeletes, Sortable;

    protected $fillable = ['type', 'name', 'slug', 'description', 'sort_order'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'type' => BoardType::class,
            'description' => CleanHtml::class,
            'sort_order' => 'integer',
        ];
    }

    public function slugSource(): string
    {
        return 'name';
    }

    /**
     * @return HasMany<BoardMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(BoardMember::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Members whose term is still running: no end year, or an end year not before the current year.
     *
     * @return HasMany<BoardMember, $this>
     */
    public function currentMembers(): HasMany
    {
        $year = now('Europe/Istanbul')->year;

        return $this->members()->where(function (Builder $query) use ($year): void {
            $query->whereNull('term_end')->orWhere('term_end', '>=', $year);
        });
    }

    /**
     * Past chairs (term ended before the current year, the complement of currentMembers), latest term first. Only meaningful for the "yonetim-kurulu" board.
     * A person with several terms yields one row per term.
     *
     * @return HasMany<BoardMember, $this>
     */
    public function formerChairs(): HasMany
    {
        return $this->hasMany(BoardMember::class)
            ->where('is_chair', true)
            ->where('term_end', '<', now('Europe/Istanbul')->year)
            ->orderByDesc('term_start')
            ->orderByDesc('id');
    }
}
