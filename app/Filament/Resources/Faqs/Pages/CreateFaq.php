<?php

namespace App\Filament\Resources\Faqs\Pages;

use App\Filament\Resources\Faqs\FaqResource;
use App\Policies\FaqPolicy;
use Filament\Resources\Pages\CreateRecord;

class CreateFaq extends CreateRecord
{
    protected static string $resource = FaqResource::class;

    /**
     * Server-side re-check: whatever the form state was, a scholarship-only user can only create "burs" questions.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        abort_unless(
            FaqPolicy::canWriteCategory(auth()->user(), 'create', $data['category'] ?? null),
            403,
        );

        return $data;
    }
}
