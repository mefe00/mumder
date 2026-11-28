<?php

namespace App\Casts;

use App\Support\SafeUrl;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Stores only allow-listed URLs. Invalid values become null instead of throwing.
 *
 * Use `SafeUrlCast::class.':relative'` to also accept site-relative paths.
 *
 * @implements CastsAttributes<string|null, string|null>
 */
class SafeUrlCast implements CastsAttributes
{
    private readonly bool $allowRelative;

    public function __construct(string $option = '')
    {
        $this->allowRelative = $option === 'relative';
    }

    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : (string) $value;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : SafeUrl::clean((string) $value, $this->allowRelative);
    }
}
