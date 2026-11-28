<?php

namespace App\Filament\Resources\FormSubmissions\Pages;

use App\Filament\Concerns\ApplicationTableParts;
use App\Filament\Resources\FormSubmissions\FormSubmissionResource;
use Filament\Resources\Pages\EditRecord;

class EditFormSubmission extends EditRecord
{
    protected static string $resource = FormSubmissionResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        // Mount only: re-renders and failed saves do not log again.
        ApplicationTableParts::logViewed($this->getRecord());
    }
}
