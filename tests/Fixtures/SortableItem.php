<?php

namespace Tests\Fixtures;

use App\Models\Concerns\Sortable;
use Illuminate\Database\Eloquent\Model;

/**
 * Test-only model for the Sortable trait.
 */
class SortableItem extends Model
{
    use Sortable;

    protected $table = 'fixture_items';

    protected $guarded = [];
}
