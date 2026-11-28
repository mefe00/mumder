<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Turkish IBAN: "TR" + 24 digits (26 characters), spaces ignored, ISO 7064 mod-97 check.
 */
class Iban implements ValidationRule
{
    /** Upper case without any whitespace, the form IBANs are stored in. */
    public static function normalize(string $value): string
    {
        return strtoupper((string) preg_replace('/\s+/u', '', $value));
    }

    public static function isValid(mixed $value): bool
    {
        if (! is_string($value)) {
            return false;
        }

        $iban = self::normalize($value);

        if (preg_match('/^TR\d{24}$/', $iban) !== 1) {
            return false;
        }

        // Move the country code and check digits to the end, then turn letters into numbers (T = 29, R = 27).
        $rearranged = substr($iban, 4).'2927'.substr($iban, 2, 2);

        $remainder = 0;

        foreach (str_split($rearranged, 7) as $chunk) {
            $remainder = (int) ($remainder.$chunk) % 97;
        }

        return $remainder === 1;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::isValid($value)) {
            $fail(':attribute geçerli bir Türkiye IBAN numarası olmalıdır (TR ile başlayan 26 karakter).');
        }
    }
}
