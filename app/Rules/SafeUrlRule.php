<?php

namespace App\Rules;

use App\Support\SafeUrl;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class SafeUrlRule implements ValidationRule
{
    public function __construct(private readonly bool $allowRelative = false) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || SafeUrl::clean($value, $this->allowRelative) === null) {
            $fail($this->allowRelative
                ? ':attribute alanı http, https, mailto, tel bağlantısı veya / ile başlayan site içi yol olmalıdır.'
                : ':attribute alanı http, https, mailto veya tel bağlantısı olmalıdır.');
        }
    }
}
