<?php

namespace App\Filament\Resources\PartnerInstitutions\Pages;

use App\Filament\Resources\PartnerInstitutions\PartnerInstitutionResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewPartnerInstitution extends ViewRecord
{
    protected static string $resource = PartnerInstitutionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
