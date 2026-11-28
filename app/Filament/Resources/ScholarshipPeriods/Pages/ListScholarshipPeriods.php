<?php

namespace App\Filament\Resources\ScholarshipPeriods\Pages;

use App\Filament\Resources\ScholarshipPeriods\ScholarshipPeriodResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListScholarshipPeriods extends ListRecords
{
    protected static string $resource = ScholarshipPeriodResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
