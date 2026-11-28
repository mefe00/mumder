<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Enums\RoleName;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Roles\SyncRolePermissions;
use App\Support\Permissions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

class EditRole extends EditRecord
{
    protected static string $resource = RoleResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Role $role */
        $role = $this->getRecord();
        $granted = $role->permissions->pluck('name')->all();

        $data['label'] = RoleName::labelFor($role->name);
        $data['permissions'] = [];

        foreach (Permissions::RESOURCES as $resource) {
            $data['permissions'][$resource] = array_values(array_filter(
                $granted,
                static fn (string $name): bool => str_starts_with($name, "{$resource}."),
            ));
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        abort_unless($record instanceof Role, 404);

        /** @var array<string, array<int, string>> $groups */
        $groups = $data['permissions'] ?? [];

        app(SyncRolePermissions::class)->handle($record, array_merge([], ...array_values($groups)));

        return $record;
    }
}
