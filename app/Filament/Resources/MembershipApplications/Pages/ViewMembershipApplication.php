<?php

namespace App\Filament\Resources\MembershipApplications\Pages;

use App\Filament\Concerns\ApplicationTableParts;
use App\Filament\Resources\MembershipApplications\MembershipApplicationResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewMembershipApplication extends ViewRecord
{
    protected static string $resource = MembershipApplicationResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        ApplicationTableParts::logViewed($this->getRecord());
    }

    protected function getHeaderActions(): array
    {
        return [
            ApplicationTableParts::revealAction(MembershipApplicationResource::revealFields()),
            EditAction::make(),
            DeleteAction::make()
                ->successRedirectUrl(MembershipApplicationResource::getUrl()),
        ];
    }
}
