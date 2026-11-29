<?php

namespace App\Import\Legacy\Steps;

use App\Import\Legacy\ImportContext;

/**
 * icerikler -> posts, galleries, events (Task 5).
 */
class ContentStep implements Step
{
    public function name(): string
    {
        return 'Haber ve etkinlikler';
    }

    public function run(ImportContext $ctx): void
    {
        // Filled in by a later task.
    }
}
