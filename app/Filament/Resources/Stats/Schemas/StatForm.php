<?php

namespace App\Filament\Resources\Stats\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class StatForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Ana')
                    ->schema([
                        TextInput::make('label')
                            ->label('Etiket')
                            ->required()
                            ->maxLength(80),
                        TextInput::make('value')
                            ->label('Değer')
                            ->helperText('Biçimli girilir: "1.250", "30".')
                            ->required()
                            ->maxLength(20),
                        TextInput::make('suffix')
                            ->label('Ek')
                            ->helperText('Örneğin "+" ya da "%".')
                            ->maxLength(10),
                    ]),
            ]);
    }
}
