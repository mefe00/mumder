<?php

namespace App\Filament\Exports\Concerns;

/**
 * Text coming from the public must not run as a formula when the export is opened in a spreadsheet.
 */
trait NeutralisesFormulas
{
    /**
     * A cell that starts with = + - @ (or a control character) would run as a formula in a spreadsheet.
     */
    protected static function safe(mixed $value): string
    {
        $text = is_scalar($value) ? (string) $value : '';

        return preg_match('/^[=+\-@\t\r]/', $text) === 1 ? "'".$text : $text;
    }
}
