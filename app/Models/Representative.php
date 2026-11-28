<?php

namespace App\Models;

use App\Enums\RepresentativeScope;
use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\Sortable;
use Database\Factories\RepresentativeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property RepresentativeScope $scope
 * @property string $location_name
 * @property int $person_id
 */
class Representative extends Model
{
    /** @use HasFactory<RepresentativeFactory> */
    use HasFactory, LogsChanges, SoftDeletes, Sortable;

    protected $fillable = ['scope', 'location_name', 'person_id', 'contact_phone', 'contact_email', 'sort_order'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'scope' => RepresentativeScope::class,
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
}
