<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\Concerns\GuardsSuperAdminRole;
use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    use GuardsSuperAdminRole;

    protected static string $resource = UserResource::class;

    protected function beforeCreate(): void
    {
        $this->assertCanAssignSelectedRoles();
    }
}
