<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Generates a Turkish-transliterated, unique slug once, when the record has none.
 *
 * Trashed records keep their slug reserved, so a restored record never collides.
 *
 * @mixin Model
 */
trait HasUniqueSlug
{
    private const SLUG_MAX_LENGTH = 100;

    public static function bootHasUniqueSlug(): void
    {
        static::saving(function (Model $model): void {
            if (blank($model->getAttribute('slug'))) {
                /** @var static $model */
                $model->setAttribute('slug', $model->generateUniqueSlug());
            }
        });
    }

    /**
     * Name of the attribute the slug is derived from.
     */
    public function slugSource(): string
    {
        return 'title';
    }

    protected function generateUniqueSlug(): string
    {
        $base = Str::slug((string) $this->getAttribute($this->slugSource()), '-', 'tr');
        $base = trim(mb_substr($base, 0, self::SLUG_MAX_LENGTH), '-');

        if ($base === '') {
            $base = Str::slug(class_basename($this), '-', 'tr');
        }

        $slug = $base;
        $suffix = 2;

        while ($this->slugExists($slug)) {
            $tail = '-'.$suffix++;
            $slug = rtrim(mb_substr($base, 0, self::SLUG_MAX_LENGTH - mb_strlen($tail)), '-').$tail;
        }

        return $slug;
    }

    private function slugExists(string $slug): bool
    {
        return $this->newQueryWithoutScopes()
            ->where('slug', $slug)
            ->when($this->exists, fn ($query) => $query->whereKeyNot($this->getKey()))
            ->exists();
    }
}
