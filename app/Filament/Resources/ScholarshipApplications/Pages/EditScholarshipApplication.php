<?php

namespace App\Filament\Resources\ScholarshipApplications\Pages;

use App\Filament\Concerns\ApplicationTableParts;
use App\Filament\Concerns\SavesHandlingFieldsOnly;
use App\Filament\Resources\ScholarshipApplications\ScholarshipApplicationResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditScholarshipApplication extends EditRecord
{
    use SavesHandlingFieldsOnly;

    protected static string $resource = ScholarshipApplicationResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        // Mount only: re-renders and failed saves do not log again.
        ApplicationTableParts::logViewed($this->getRecord());
    }

    protected function getHeaderActions(): array
    {
        return [
            ApplicationTableParts::revealAction(ScholarshipApplicationResource::revealFields()),
            ViewAction::make(),
        ];
    }
}
