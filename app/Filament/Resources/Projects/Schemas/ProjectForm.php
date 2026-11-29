<?php

namespace App\Filament\Resources\Projects\Schemas;

use App\Enums\ProjectStatus;
use App\Filament\Forms\ImageWithAlt;
use App\Filament\Forms\PublishSection;
use App\Filament\Forms\SeoSection;
use App\Models\Project;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Ana')
                    ->schema([
                        TextInput::make('name')
                            ->label('Ad')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('slug')
                            ->label('Bağlantı adı (slug)')
                            ->helperText('Boş bırakılırsa addan otomatik üretilir.')
                            ->maxLength(255)
                            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                            ->unique(Project::class, 'slug', ignoreRecord: true),
                        Select::make('progress')
                            ->label('Proje durumu')
                            ->options(ProjectStatus::class)
                            ->default(ProjectStatus::Running)
                            ->required()
                            ->native(false),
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
                Section::make('Medya')
                    ->schema([
                        ImageWithAlt::make(),
                    ]),
                PublishSection::make('projects'),
                SeoSection::make(),
            ]);
    }
}
