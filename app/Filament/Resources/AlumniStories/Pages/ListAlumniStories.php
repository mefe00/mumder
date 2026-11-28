<?php

namespace App\Filament\Resources\AlumniStories\Pages;

use App\Filament\Resources\AlumniStories\AlumniStoryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAlumniStories extends ListRecords
{
    protected static string $resource = AlumniStoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
