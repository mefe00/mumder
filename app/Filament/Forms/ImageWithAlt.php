<?php

namespace App\Filament\Forms;

use Filament\Forms\Components\Slider;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;

class ImageWithAlt
{
    /**
     * Image upload with a required alt text and a focal point.
     *
     * Fields: "{collection}" (upload), "{prefix}_alt", "{prefix}_focal_x", "{prefix}_focal_y".
     */
    public static function make(string $collection = 'cover', string $prefix = 'cover'): Group
    {
        return Group::make([
            SpatieMediaLibraryFileUpload::make($collection)
                ->label('Görsel')
                ->collection($collection)
                ->image()
                ->imageEditor()
                ->openable()
                ->maxSize(8192)
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->live(),
            TextInput::make("{$prefix}_alt")
                ->label('Alternatif metin')
                ->helperText('Görseli görmeyen ziyaretçiler için kısa bir açıklama.')
                ->maxLength(160)
                ->required(fn (Get $get): bool => filled($get($collection))),
            Slider::make("{$prefix}_focal_x")
                ->label('Odak noktası: yatay (%)')
                ->range(0, 100)
                ->step(1)
                ->default(50)
                ->tooltips(),
            Slider::make("{$prefix}_focal_y")
                ->label('Odak noktası: dikey (%)')
                ->range(0, 100)
                ->step(1)
                ->default(50)
                ->tooltips(),
        ])->columnSpanFull();
    }
}
