<?php

namespace App\Filament\Resources\Documents\Schemas;

use App\Enums\DocumentCategory;
use App\Models\Document;
use App\Rules\RealMimeTypeRule;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DocumentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Ana')
                    ->schema([
                        Select::make('category')
                            ->label('Kategori')
                            ->options(DocumentCategory::class)
                            ->required()
                            ->native(false),
                        TextInput::make('title')
                            ->label('Başlık')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('year')
                            ->label('Yıl')
                            ->integer()
                            ->minValue(1900)
                            ->maxValue((int) date('Y') + 1),
                        SpatieMediaLibraryFileUpload::make('file')
                            ->label('Dosya')
                            ->collection('file')
                            ->acceptedFileTypes(Document::FILE_MIME_TYPES)
                            ->maxSize(Document::FILE_MAX_KB)
                            ->rule(new RealMimeTypeRule(Document::FILE_MIME_TYPES))
                            ->helperText('PDF veya ZIP, en fazla 50 MB.')
                            ->required()
                            ->downloadable()
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
