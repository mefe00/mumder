<?php

namespace App\Filament\Forms;

use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;

class SeoSection
{
    public static function make(): Section
    {
        return Section::make('SEO')
            ->description('Boş bırakılan alanlar başlık ve içerikten otomatik üretilir.')
            ->collapsed()
            ->columnSpanFull()
            ->schema([
                TextInput::make('seo_title')
                    ->label('SEO başlığı')
                    ->maxLength(70)
                    ->live(onBlur: true)
                    ->helperText(fn (?string $state): string => mb_strlen((string) $state).' / 70'),
                Textarea::make('seo_description')
                    ->label('SEO açıklaması')
                    ->rows(3)
                    ->maxLength(170)
                    ->live(onBlur: true)
                    ->helperText(fn (?string $state): string => mb_strlen((string) $state).' / 170'),
                SpatieMediaLibraryFileUpload::make('og_image')
                    ->label('Paylaşım görseli')
                    ->collection('og_image')
                    ->image()
                    ->imageEditor()
                    ->maxSize(8192)
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->helperText('Boş bırakılırsa kapak görseli kullanılır.'),
            ]);
    }
}
