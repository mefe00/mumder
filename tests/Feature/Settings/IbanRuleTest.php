<?php

use App\Rules\Iban;
use Illuminate\Support\Facades\Validator;

function ibanPasses(mixed $value): bool
{
    return Validator::make(['iban' => $value], ['iban' => [new Iban]])->passes();
}

it('accepts a valid Turkish IBAN with or without spaces and any case', function () {
    expect(ibanPasses('TR330006100519786457841326'))->toBeTrue()
        ->and(ibanPasses('TR33 0006 1005 1978 6457 8413 26'))->toBeTrue()
        ->and(ibanPasses('tr33 0006 1005 1978 6457 8413 26'))->toBeTrue();
});

it('rejects an IBAN with a changed digit', function () {
    expect(ibanPasses('TR330006100519786457841327'))->toBeFalse()
        ->and(ibanPasses('TR340006100519786457841326'))->toBeFalse();
});

it('rejects wrong length, wrong country and non-string values', function () {
    expect(ibanPasses('TR3300061005197864578413'))->toBeFalse()
        ->and(ibanPasses('TR33000610051978645784132600'))->toBeFalse()
        ->and(ibanPasses('DE89370400440532013000'))->toBeFalse()
        ->and(ibanPasses('TR33000610051978645784132A'))->toBeFalse()
        ->and(ibanPasses(['TR330006100519786457841326']))->toBeFalse();
});

it('normalizes an IBAN to upper case without spaces', function () {
    expect(Iban::normalize('tr33 0006 1005 1978 6457 8413 26'))->toBe('TR330006100519786457841326');
});
