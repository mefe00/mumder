<?php

namespace App\Filament\Resources\Faqs\Schemas;

use App\Enums\FaqCategory;
use App\Filament\Resources\Faqs\FaqResource;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class FaqForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Ana')
                    ->schema([
                        // Scholarship-only users get the category fixed to "burs": disabled but still
                        // submitted, restricted by the validation rule, and re-checked on the pages.
                        Select::make('category')
                            ->label('Kategori')
                            ->options(FaqCategory::class)
                            ->default(fn (): ?string => FaqResource::isScholarshipOnly() ? FaqCategory::Scholarship->value : null)
                            ->in(fn (): array => FaqResource::isScholarshipOnly()
                                ? [FaqCategory::Scholarship->value]
                                : array_column(FaqCategory::cases(), 'value'))
                            ->disabled(fn (): bool => FaqResource::isScholarshipOnly())
                            ->dehydrated()
                            ->required()
                            ->native(false),
                        TextInput::make('question')
                            ->label('Soru')
                            ->required()
                            ->maxLength(255),
                        RichEditor::make('answer')
                            ->label('Cevap')
                            ->required()
                            ->disableToolbarButtons(['codeBlock', 'attachFiles'])
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
