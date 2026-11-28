<?php

namespace App\Filament\Resources\MembershipApplications\Pages;

use App\Filament\Concerns\ApplicationTableParts;
use App\Filament\Concerns\SavesHandlingFieldsOnly;
use App\Filament\Resources\MembershipApplications\MembershipApplicationResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditMembershipApplication extends EditRecord
{
    use SavesHandlingFieldsOnly;

    protected static string $resource = MembershipApplicationResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        // Mount only: re-renders and failed saves do not log again.
        ApplicationTableParts::logViewed($this->getRecord());
    }

    /**
     * @return array<int, string>
     */
    protected function handlingFields(): array
    {
        return ['status', 'assigned_to', 'internal_note', 'approved_at', 'member_number'];
    }

    protected function getHeaderActions(): array
    {
        return [
            ApplicationTableParts::revealAction(MembershipApplicationResource::revealFields()),
            ViewAction::make(),
        ];
    }
}
