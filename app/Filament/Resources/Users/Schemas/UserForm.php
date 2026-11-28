<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\RoleName;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Role;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Hesap')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Ad Soyad')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('E-posta')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        Select::make('roles')
                            ->label('Roller')
                            ->relationship(
                                'roles',
                                'name',
                                modifyQueryUsing: fn (Builder $query): Builder => auth()->user()?->isSuperAdmin()
                                    ? $query
                                    : $query->where('name', '!=', RoleName::SuperAdmin->value),
                            )
                            ->getOptionLabelFromRecordUsing(fn (Role $record): string => RoleName::labelFor($record->name))
                            ->multiple()
                            ->preload()
                            ->helperText('Rolü olmayan kullanıcı panele giremez.'),
                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true)
                            ->helperText('Pasif kullanıcılar panele giremez.'),
                        TextInput::make('password')
                            ->label('Parola')
                            ->password()
                            ->revealable()
                            ->autocomplete('new-password')
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->minLength(12)
                            ->maxLength(255)
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText('En az 12 karakter. Düzenlerken boş bırakırsanız parola değişmez.'),
                    ]),
            ]);
    }
}
