<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\Sortable;
use Database\Factories\StatFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * "Sayılarla MÜMDER" figure. The value is kept as formatted text ("1.250", "30").
 *
 * @property int $id
 * @property string $label
 * @property string $value
 * @property string|null $suffix
 */
class Stat extends Model
{
    /** @use HasFactory<StatFactory> */
    use HasFactory, LogsChanges, Sortable;

    protected $fillable = ['label', 'value', 'suffix'];
}
