<?php

namespace App\Import\Legacy\Steps;

use App\Import\Legacy\ImportContext;

/**
 * uyeler -> people (Task 4).
 */
class PeopleStep implements Step
{
    public function name(): string
    {
        return 'Kişiler';
    }

    public function run(ImportContext $ctx): void
    {
        // Filled in by a later task.
    }
}
