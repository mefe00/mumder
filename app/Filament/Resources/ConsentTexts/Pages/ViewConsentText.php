<?php

namespace App\Filament\Resources\ConsentTexts\Pages;

use App\Filament\Resources\ConsentTexts\ConsentTextResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewConsentText extends ViewRecord
{
    protected static string $resource = ConsentTextResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ConsentTextResource::newVersionAction(),
            ConsentTextResource::publishAction(),
            EditAction::make(),
        ];
    }
}
