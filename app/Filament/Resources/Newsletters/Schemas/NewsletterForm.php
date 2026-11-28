<?php

namespace App\Filament\Resources\Newsletters\Schemas;

use App\Filament\Forms\ImageWithAlt;
use App\Models\Newsletter;
use App\Rules\RealMimeTypeRule;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class NewsletterForm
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
                        DatePicker::make('issue_date')
                            ->label('Sayı tarihi')
                            ->required()
                            ->native(false)
                            ->displayFormat('d.m.Y'),
                        SpatieMediaLibraryFileUpload::make('pdf')
                            ->label('PDF dosyası')
                            ->collection('pdf')
                            ->acceptedFileTypes(Newsletter::PDF_MIME_TYPES)
                            ->maxSize(Newsletter::PDF_MAX_KB)
                            ->rule(new RealMimeTypeRule(Newsletter::PDF_MIME_TYPES))
                            ->helperText('Yalnızca PDF, en fazla 20 MB.')
                            ->required()
                            ->downloadable()
                            ->columnSpanFull(),
                    ]),
                Section::make('Kapak')
                    ->schema([
                        ImageWithAlt::make('cover', 'cover'),
                    ]),
            ]);
    }
}
