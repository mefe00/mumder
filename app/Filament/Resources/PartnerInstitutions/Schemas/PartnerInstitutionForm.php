<?php

namespace App\Filament\Resources\PartnerInstitutions\Schemas;

use App\Filament\Forms\ImageWithAlt;
use App\Models\PartnerInstitution;
use App\Rules\SafeUrlRule;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PartnerInstitutionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Ana')
                    ->schema([
                        TextInput::make('name')
                            ->label('Kurum adı')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('category')
                            ->label('Kategori')
                            ->helperText('Önceki kategorilerden seçebilir ya da yenisini yazabilirsiniz.')
                            ->datalist(fn (): array => PartnerInstitution::categories())
                            ->maxLength(100),
                        Textarea::make('benefit')
                            ->label('Sağlanan fayda')
                            ->rows(3)
                            ->maxLength(2000),
                        TextInput::make('url')
                            ->label('Bağlantı')
                            ->helperText('Tam adres (https://...), mailto: veya tel: bağlantısı.')
                            ->maxLength(500)
                            ->rule(new SafeUrlRule),
                        DatePicker::make('valid_until')
                            ->label('Geçerlilik tarihi')
                            ->helperText('Boş bırakılırsa süresiz kabul edilir. Bu tarihten sonra site listesinde görünmez.'),
                    ]),
                Section::make('Logo')
                    ->description('PNG, JPEG veya WebP. SVG kabul edilmez.')
                    ->schema([
                        ImageWithAlt::make('logo', 'logo'),
                    ]),
            ]);
    }
}
