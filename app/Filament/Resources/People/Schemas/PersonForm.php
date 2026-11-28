<?php

namespace App\Filament\Resources\People\Schemas;

use App\Filament\Forms\ImageWithAlt;
use App\Rules\SafeUrlRule;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PersonForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Kimlik')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Ad Soyad')
                            ->required()
                            ->maxLength(191),
                        TextInput::make('slug')
                            ->label('Bağlantı adı')
                            ->helperText('Boş bırakılırsa addan üretilir.')
                            ->maxLength(255)
                            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                            ->unique(ignoreRecord: true),
                        TextInput::make('title')
                            ->label('Unvan')
                            ->maxLength(191),
                        Toggle::make('is_founder')
                            ->label('Kurucu')
                            ->inline(false),
                    ]),
                Section::make('Fotoğraf')
                    ->schema([
                        ImageWithAlt::make('photo', 'photo'),
                    ]),
                Section::make('Biyografi')
                    ->schema([
                        RichEditor::make('bio')
                            ->label('Biyografi')
                            ->disableToolbarButtons(['codeBlock', 'attachFiles'])
                            ->columnSpanFull(),
                    ]),
                Section::make('Sosyal medya')
                    ->columns(2)
                    ->schema([
                        self::urlInput('linkedin_url', 'LinkedIn'),
                        self::urlInput('x_url', 'X'),
                        self::urlInput('instagram_url', 'Instagram'),
                        self::urlInput('facebook_url', 'Facebook'),
                    ]),
            ]);
    }

    private static function urlInput(string $name, string $label): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->url()
            ->rule(new SafeUrlRule)
            ->maxLength(255);
    }
}
