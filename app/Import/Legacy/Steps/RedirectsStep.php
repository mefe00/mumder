<?php

namespace App\Import\Legacy\Steps;

use App\Import\Legacy\ImportContext;

/**
 * Old URLs -> redirects (Task 7).
 */
class RedirectsStep implements Step
{
    public function name(): string
    {
        return 'Yönlendirmeler';
    }

    public function run(ImportContext $ctx): void
    {
        // Filled in by a later task.
    }
}
