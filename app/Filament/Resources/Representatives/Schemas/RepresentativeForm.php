<?php

namespace App\Filament\Resources\Representatives\Schemas;

use App\Enums\RepresentativeScope;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class RepresentativeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Temsilcilik')
                    ->columns(2)
                    ->schema([
                        Select::make('scope')
                            ->label('Kapsam')
                            ->options(RepresentativeScope::class)
                            ->required()
                            ->native(false),
                        TextInput::make('location_name')
                            ->label('Yer adı')
                            ->helperText('İl ya da ülke adı.')
                            ->required()
                            ->maxLength(100),
                        Select::make('person_id')
                            ->label('Kişi')
                            ->relationship('person', 'name', fn (Builder $query) => $query->whereNull('people.deleted_at'))
                            ->searchable()
                            ->preload()
                            ->required()
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->label('Ad Soyad')
                                    ->required()
                                    ->maxLength(191),
                                TextInput::make('title')
                                    ->label('Unvan')
                                    ->maxLength(191),
                                Toggle::make('is_founder')
                                    ->label('Kurucu'),
                            ])
                            ->columnSpanFull(),
                        TextInput::make('contact_phone')
                            ->label('Telefon')
                            ->tel()
                            ->maxLength(50),
                        TextInput::make('contact_email')
                            ->label('E-posta')
                            ->email()
                            ->maxLength(191),
                    ]),
            ]);
    }
}
