<?php

namespace App\Filament\Resources\Services\Schemas;

use App\Filament\Forms\ImageWithAlt;
use App\Rules\SafeUrlRule;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ServiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Ana')
                    ->schema([
                        TextInput::make('title')
                            ->label('Başlık')
                            ->required()
                            ->maxLength(120),
                        Textarea::make('description')
                            ->label('Açıklama')
                            ->required()
                            ->rows(3)
                            ->maxLength(300),
                        TextInput::make('link')
                            ->label('Bağlantı')
                            ->helperText('Site içi yol (/burs gibi), tam adres (https://...), mailto: veya tel: bağlantısı.')
                            ->maxLength(500)
                            ->rule(new SafeUrlRule(true)),
                    ]),
                Section::make('Görsel')
                    ->description('İsteğe bağlı.')
                    ->schema([
                        ImageWithAlt::make('image', 'image'),
                    ]),
            ]);
    }
}
