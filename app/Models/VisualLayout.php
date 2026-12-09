<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property list<array<string, mixed>>|null $draft
 * @property list<array<string, mixed>>|null $published
 * @property int $revision
 */
class VisualLayout extends Model
{
    protected $fillable = ['target', 'draft', 'published', 'revision'];

    protected function casts(): array
    {
        return ['draft' => 'array', 'published' => 'array', 'revision' => 'integer'];
    }

    /** @return HasMany<VisualLayoutVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(VisualLayoutVersion::class);
    }
}
