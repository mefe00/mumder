<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * For the edit page of an application: whatever the request carries, only the handling fields are
 * written. The applicant's own data cannot be changed from the panel.
 */
trait SavesHandlingFieldsOnly
{
    /**
     * @return array<int, string>
     */
    protected function handlingFields(): array
    {
        return ['status', 'assigned_to', 'internal_note'];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        // forceFill: the approval fields are deliberately not mass assignable on the model.
        $record->forceFill(Arr::only($data, $this->handlingFields()))->save();

        return $record;
    }
}
