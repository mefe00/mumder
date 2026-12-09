<?php

namespace App\Casts;

use App\Support\RichText;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Sanitizes rich text on assignment, so unsafe markup never reaches the database.
 *
 * @implements CastsAttributes<string|null, string|null>
 */
class CleanHtml implements CastsAttributes
{
    public function __construct(private readonly string $options = '') {}

    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : (string) $value;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : RichText::clean((string) $value, allowImages: $this->options === 'images');
    }
}
