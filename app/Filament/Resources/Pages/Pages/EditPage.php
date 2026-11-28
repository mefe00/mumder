<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Actions\PreviewAction;
use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use App\Policies\PagePolicy;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            PreviewAction::make(),
            DeleteAction::make(),
            RestoreAction::make(),
            ForceDeleteAction::make(),
        ];
    }

    /**
     * Server-side re-check for scholarship-only users: whatever the form state was, the structural
     * fields are never written, so the page cannot leave the scholarship section.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (PageResource::isScholarshipOnly()) {
            unset($data['slug'], $data['parent_id'], $data['template'], $data['template_options'], $data['sort_order']);

            /** @var Page $record */
            $record = $this->getRecord();

            abort_unless($record->isInSection(PagePolicy::SCHOLARSHIP_SECTION), 403);
        }

        return $data;
    }
}
