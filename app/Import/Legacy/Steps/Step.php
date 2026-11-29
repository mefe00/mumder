<?php

namespace App\Import\Legacy\Steps;

use App\Import\Legacy\ImportContext;

interface Step
{
    /**
     * Turkish label shown on the console.
     */
    public function name(): string;

    public function run(ImportContext $ctx): void;
}
