<?php

namespace App\Filament\Resources\Roles\Tables;

use App\Enums\RoleName;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Spatie\Permission\Models\Role;

class RolesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Ad')
                    ->formatStateUsing(fn (string $state): string => RoleName::labelFor($state))
                    ->description(fn (Role $record): string => $record->name),
                TextColumn::make('users_count')
                    ->label('Kullanıcı sayısı')
                    ->counts('users'),
                TextColumn::make('permissions_count')
                    ->label('İzin sayısı')
                    ->counts('permissions')
                    ->formatStateUsing(fn (Role $record, mixed $state): string => $record->name === RoleName::SuperAdmin->value ? 'Tümü' : (string) $state),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
