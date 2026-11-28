<?php

namespace App\Filament\Resources\ConsentTexts\Pages;

use App\Filament\Resources\ConsentTexts\ConsentTextResource;
use Filament\Resources\Pages\EditRecord;

class EditConsentText extends EditRecord
{
    protected static string $resource = ConsentTextResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ConsentTextResource::publishAction(),
        ];
    }
}
