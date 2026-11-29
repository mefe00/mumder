<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\Concerns\GuardsSuperAdminRole;
use App\Filament\Resources\Users\Concerns\LogsRoleChanges;
use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    use GuardsSuperAdminRole, LogsRoleChanges;

    protected static string $resource = UserResource::class;

    protected function beforeSave(): void
    {
        $this->assertCanAssignSelectedRoles();
        $this->assertKeepsLastSuperAdmin($this->getRecord());
        $this->rememberRoles();
    }

    protected function afterSave(): void
    {
        $this->logRoleChanges();
    }
}
