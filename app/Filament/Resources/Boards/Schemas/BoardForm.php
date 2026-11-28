<?php

namespace App\Filament\Resources\Boards\Schemas;

use App\Enums\BoardType;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BoardForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Kurul')
                    ->columns(2)
                    ->schema([
                        Select::make('type')
                            ->label('Tür')
                            ->options(BoardType::class)
                            ->required()
                            ->native(false),
                        TextInput::make('name')
                            ->label('Ad')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('slug')
                            ->label('Bağlantı adı')
                            ->helperText('Boş bırakılırsa addan üretilir.')
                            ->maxLength(255)
                            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                            ->unique(ignoreRecord: true),
                        RichEditor::make('description')
                            ->label('Açıklama')
                            ->disableToolbarButtons(['codeBlock', 'attachFiles'])
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
