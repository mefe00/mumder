<?php

namespace App\Filament\Resources\Events\Schemas;

use App\Filament\Forms\ImageWithAlt;
use App\Filament\Forms\PublishSection;
use App\Filament\Forms\SeoSection;
use App\Models\Event;
use App\Rules\SafeUrlRule;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EventForm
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
                            ->maxLength(255),
                        TextInput::make('slug')
                            ->label('Bağlantı adı (slug)')
                            ->helperText('Boş bırakılırsa başlıktan otomatik üretilir.')
                            ->maxLength(255)
                            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                            ->unique(Event::class, 'slug', ignoreRecord: true),
                        Textarea::make('summary')
                            ->label('Özet')
                            ->rows(3)
                            ->maxLength(300),
                        RichEditor::make('body')
                            ->label('Gövde')
                            ->required()
                            ->disableToolbarButtons(['codeBlock', 'attachFiles'])
                            ->columnSpanFull(),
                    ]),
                Section::make('Zaman ve yer')
                    ->columns(2)
                    ->schema([
                        DateTimePicker::make('starts_at')
                            ->label('Başlangıç')
                            ->seconds(false)
                            ->required(),
                        DateTimePicker::make('ends_at')
                            ->label('Bitiş')
                            ->seconds(false)
                            ->afterOrEqual('starts_at')
                            ->validationMessages(['after_or_equal' => Event::END_BEFORE_START_MESSAGE])
                            ->helperText('Boş bırakılırsa etkinlik başlangıç anında biter sayılır.'),
                        TextInput::make('location')
                            ->label('Yer')
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ]),
                Section::make('Bağlantılar')
                    ->columns(2)
                    ->schema([
                        TextInput::make('map_url')
                            ->label('Harita bağlantısı')
                            ->maxLength(500)
                            ->rule(new SafeUrlRule),
                        TextInput::make('registration_url')
                            ->label('Kayıt bağlantısı')
                            ->maxLength(500)
                            ->rule(new SafeUrlRule),
                    ]),
                Section::make('Medya')
                    ->schema([
                        ImageWithAlt::make(),
                    ]),
                PublishSection::make('events'),
                SeoSection::make(),
            ]);
    }
}
