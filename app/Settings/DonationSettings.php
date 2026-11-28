<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class DonationSettings extends Settings
{
    // Each item: bank_name, branch, account_holder, iban (normalized), currency (TRY, USD or EUR).
    // @phpstan-var, not @var: spatie/laravel-settings would try to infer an array cast from @var generics.
    /** @phpstan-var array<int, array<string, string|null>> */
    public array $bank_accounts;

    public static function group(): string
    {
        return 'donation';
    }
}
