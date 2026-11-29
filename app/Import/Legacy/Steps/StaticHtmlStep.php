<?php

namespace App\Import\Legacy\Steps;

use App\Import\Legacy\ImportContext;

/**
 * Static HTML pages -> pages, partner institutions and the like (Task 6).
 */
class StaticHtmlStep implements Step
{
    public function name(): string
    {
        return 'Statik sayfalar';
    }

    public function run(ImportContext $ctx): void
    {
        // Filled in by a later task.
    }
}
