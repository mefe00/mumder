<?php

namespace App\Filament\Resources\AlumniStories\Pages;

use App\Filament\Actions\PreviewAction;
use App\Filament\Resources\AlumniStories\AlumniStoryResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditAlumniStory extends EditRecord
{
    protected static string $resource = AlumniStoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            PreviewAction::make(),
            DeleteAction::make(),
            RestoreAction::make(),
            ForceDeleteAction::make(),
        ];
    }
}
