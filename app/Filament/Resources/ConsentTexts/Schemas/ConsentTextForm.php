<?php

namespace App\Filament\Resources\ConsentTexts\Schemas;

use App\Enums\ConsentType;
use App\Filament\Forms\RichBody;
use App\Models\ConsentText;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ConsentTextForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make()
                    ->schema([
                        Select::make('type')
                            ->label('Tür')
                            ->options(ConsentType::class)
                            ->required()
                            ->native(false)
                            // The type fixes the version series, so it can only be chosen on creation.
                            ->disabled(fn (?ConsentText $record): bool => $record !== null)
                            ->dehydrated(fn (?ConsentText $record): bool => $record === null),
                        TextInput::make('version')
                            ->label('Sürüm')
                            ->helperText('Kayıtta otomatik verilir.')
                            ->disabled()
                            ->dehydrated(false)
                            ->visible(fn (?ConsentText $record): bool => $record !== null),
                        RichBody::make('body')
                            ->label('Gövde')
                            ->required()
                            ->disabled(fn (?ConsentText $record): bool => $record?->isPublished() ?? false)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
