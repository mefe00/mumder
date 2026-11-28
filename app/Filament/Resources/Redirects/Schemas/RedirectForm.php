<?php

namespace App\Filament\Resources\Redirects\Schemas;

use App\Models\Redirect;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class RedirectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Yönlendirme')
                    ->description('Eski adres tek adımda yeni adrese gider; zincirleme yönlendirme kurulamaz.')
                    ->schema([
                        TextInput::make('from_path')
                            ->label('Kaynak yol')
                            ->helperText('/ ile başlayan eski adres, örn. /tarihcemiz.html. Sorgu dizesi ve sondaki / yok sayılır.')
                            ->required()
                            ->maxLength(500)
                            ->rule(fn (?Model $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                                $error = Redirect::fromPathError((string) $value, $record?->getKey());

                                if ($error !== null) {
                                    $fail($error);
                                }
                            }),
                        TextInput::make('to_path')
                            ->label('Hedef')
                            ->helperText('/ ile başlayan site içi yol ya da http/https bağlantısı.')
                            ->required()
                            ->maxLength(500)
                            ->rule(fn (Get $get, ?Model $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                                $error = Redirect::toPathError((string) $value, (string) $get('from_path'), $record?->getKey());

                                if ($error !== null) {
                                    $fail($error);
                                }
                            }),
                        Select::make('status_code')
                            ->label('Kod')
                            ->options([301 => '301 (kalıcı)', 302 => '302 (geçici)'])
                            ->default(301)
                            ->required()
                            ->native(false),
                    ]),
            ]);
    }
}
