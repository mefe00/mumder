<?php

namespace App\Filament\Resources\FormSubmissions\Pages;

use App\Filament\Concerns\ApplicationTableParts;
use App\Filament\Resources\FormSubmissions\FormSubmissionResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewFormSubmission extends ViewRecord
{
    protected static string $resource = FormSubmissionResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        ApplicationTableParts::logViewed($this->getRecord());
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            DeleteAction::make()
                ->successRedirectUrl(FormSubmissionResource::getUrl()),
        ];
    }
}
