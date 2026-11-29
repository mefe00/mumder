<?php

namespace App\Import\Legacy\Steps;

use App\Import\Legacy\ImportContext;

/**
 * uyelik_gorev -> board_members, representatives, alumni, people.is_founder (Task 4).
 */
class RolesStep implements Step
{
    public function name(): string
    {
        return 'Görevler';
    }

    public function run(ImportContext $ctx): void
    {
        // Filled in by a later task.
    }
}
