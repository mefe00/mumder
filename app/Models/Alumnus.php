<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\Sortable;
use Database\Factories\AlumnusFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A person recognised as a distinguished alumnus ("Değerli Mezunlarımız").
 * The photo, name and biography come from the person.
 *
 * @property int $id
 * @property int $person_id
 * @property string|null $faculty
 * @property string|null $department
 * @property int|null $graduation_year
 * @property string|null $current_position
 * @property bool $is_featured
 * @property-read Person $person
 */
class Alumnus extends Model
{
    /** @use HasFactory<AlumnusFactory> */
    use HasFactory, LogsChanges, SoftDeletes, Sortable;

    protected $table = 'alumni';

    protected $fillable = [
        'person_id', 'faculty', 'department', 'graduation_year', 'current_position', 'is_featured', 'sort_order',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'graduation_year' => 'integer',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Person, $this>
     */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class)->withTrashed();
    }

    /**
     * @return HasMany<AlumniStory, $this>
     */
    public function stories(): HasMany
    {
        return $this->hasMany(AlumniStory::class, 'alumni_id');
    }

    /**
     * Alumni shown in the featured grid, in manual order.
     *
     * @param  Builder<static>  $query
     */
    public function scopeFeatured(Builder $query): void
    {
        $query->where($this->qualifyColumn('is_featured'), true)->ordered();
    }

    /**
     * Whether a story (trashed ones included) still points at this alumnus.
     */
    public function isReferenced(): bool
    {
        return $this->stories()->withTrashed()->exists();
    }
}
