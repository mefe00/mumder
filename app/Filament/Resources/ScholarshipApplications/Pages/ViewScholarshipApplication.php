<?php

namespace App\Filament\Resources\ScholarshipApplications\Pages;

use App\Filament\Concerns\ApplicationTableParts;
use App\Filament\Resources\ScholarshipApplications\ScholarshipApplicationResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewScholarshipApplication extends ViewRecord
{
    protected static string $resource = ScholarshipApplicationResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        ApplicationTableParts::logViewed($this->getRecord());
    }

    protected function getHeaderActions(): array
    {
        return [
            ApplicationTableParts::revealAction(ScholarshipApplicationResource::revealFields()),
            EditAction::make(),
            DeleteAction::make()
                ->successRedirectUrl(ScholarshipApplicationResource::getUrl()),
        ];
    }
}
