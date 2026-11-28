<?php

namespace App\Filament\Resources\AlumniStories\Pages;

use App\Filament\Actions\PreviewAction;
use App\Filament\Resources\AlumniStories\AlumniStoryResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewAlumniStory extends ViewRecord
{
    protected static string $resource = AlumniStoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            PreviewAction::make(),
            EditAction::make(),
        ];
    }
}
