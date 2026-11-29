<?php

namespace App\Import\Legacy;

use App\Import\Legacy\Steps\ContentStep;
use App\Import\Legacy\Steps\FilesStep;
use App\Import\Legacy\Steps\PeopleStep;
use App\Import\Legacy\Steps\RedirectsStep;
use App\Import\Legacy\Steps\RolesStep;
use App\Import\Legacy\Steps\StaticHtmlStep;
use App\Import\Legacy\Steps\Step;

/**
 * The ordered steps of mumder:import. The command resolves this class from the container, so tests
 * can bind a subclass that returns an ad hoc step.
 */
class ImportPipeline
{
    /**
     * @return list<Step>
     */
    public function steps(): array
    {
        return [
            new PeopleStep,
            new RolesStep,
            new ContentStep,
            new StaticHtmlStep,
            new RedirectsStep,
            new FilesStep,
        ];
    }
}
