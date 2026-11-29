<?php

namespace App\Import\Legacy\Steps;

use App\Import\Legacy\ImportContext;

/**
 * Originals, orphan files and downloads (Task 7).
 */
class FilesStep implements Step
{
    public function name(): string
    {
        return 'Dosyalar';
    }

    public function run(ImportContext $ctx): void
    {
        // Filled in by a later task.
    }
}
