<?php

namespace App\Filament\Resources\Galleries\Schemas;

use App\Filament\Forms\PublishSection;
use App\Filament\Forms\SeoSection;
use App\Models\Gallery;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Slider;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class GalleryForm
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
                            ->unique(Gallery::class, 'slug', ignoreRecord: true),
                        Textarea::make('description')
                            ->label('Açıklama')
                            ->rows(3),
                    ]),
                Section::make('Öğeler')
                    ->description('İlk öğenin görseli galerinin kapağı olur. Öğeleri sürükleyerek sıralayabilirsiniz.')
                    ->schema([
                        Repeater::make('items')
                            ->label('Görseller')
                            ->relationship('items')
                            ->orderColumn('sort_order')
                            ->reorderableWithDragAndDrop()
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['alt'] ?? null)
                            ->addActionLabel('Görsel ekle')
                            ->columns(2)
                            ->schema(self::itemFields()),
                    ]),
                PublishSection::make('galleries'),
                SeoSection::make(),
            ]);
    }

    /**
     * The alt text lives in the "alt" column, so the shared ImageWithAlt block (which writes
     * "{prefix}_alt") cannot be used here; the same fields are declared with the item's column names.
     *
     * @return array<int, Component>
     */
    private static function itemFields(): array
    {
        return [
            SpatieMediaLibraryFileUpload::make('image')
                ->label('Görsel')
                ->collection('image')
                ->image()
                ->imageEditor()
                ->maxSize(8192)
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->required()
                ->columnSpanFull(),
            TextInput::make('alt')
                ->label('Alternatif metin')
                ->helperText('Görseli görmeyen ziyaretçiler için kısa bir açıklama.')
                ->required()
                ->maxLength(160)
                ->live(onBlur: true),
            TextInput::make('caption')
                ->label('Açıklama')
                ->maxLength(255),
            Slider::make('image_focal_x')
                ->label('Odak noktası: yatay (%)')
                ->range(0, 100)
                ->step(1)
                ->default(50)
                ->tooltips(),
            Slider::make('image_focal_y')
                ->label('Odak noktası: dikey (%)')
                ->range(0, 100)
                ->step(1)
                ->default(50)
                ->tooltips(),
        ];
    }
}
