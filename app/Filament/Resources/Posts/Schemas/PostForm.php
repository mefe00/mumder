<?php

namespace App\Filament\Resources\Posts\Schemas;

use App\Enums\PostType;
use App\Filament\Forms\ImageWithAlt;
use App\Filament\Forms\PublishSection;
use App\Filament\Forms\SeoSection;
use App\Models\Post;
use App\Rules\SafeUrlRule;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Ana')
                    ->schema([
                        Select::make('type')
                            ->label('Tür')
                            ->options(PostType::class)
                            ->default(PostType::Haber)
                            ->required()
                            ->native(false),
                        TextInput::make('title')
                            ->label('Başlık')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('slug')
                            ->label('Bağlantı adı (slug)')
                            ->helperText('Boş bırakılırsa başlıktan otomatik üretilir.')
                            ->maxLength(255)
                            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                            ->unique(Post::class, 'slug', ignoreRecord: true),
                        Textarea::make('excerpt')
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
                        Select::make('gallery_id')
                            ->label('Galeri')
                            ->relationship('gallery', 'title')
                            ->searchable()
                            ->preload(),
                    ]),
                Section::make('Manşet')
                    ->schema([
                        Toggle::make('is_featured')
                            ->label('Manşette göster'),
                        DateTimePicker::make('featured_until')
                            ->label('Manşet bitiş tarihi')
                            ->seconds(false)
                            ->helperText('Boş bırakılırsa elle kaldırılana kadar manşette kalır.'),
                    ]),
                Section::make('Kaynak')
                    ->schema([
                        TextInput::make('source_url')
                            ->label('Kaynak bağlantısı')
                            ->maxLength(500)
                            ->rule(new SafeUrlRule),
                    ]),
                PublishSection::make('posts'),
                SeoSection::make(),
            ]);
    }
}
