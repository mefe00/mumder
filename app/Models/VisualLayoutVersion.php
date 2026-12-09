<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** @property list<array<string, mixed>> $sections */
class VisualLayoutVersion extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['sections', 'user_id'];

    protected function casts(): array
    {
        return ['sections' => 'array'];
    }
}
