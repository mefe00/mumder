<?php

namespace App\Filament\Resources\ScholarshipPeriods\Schemas;

use App\Models\ScholarshipPeriod;
use Closure;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Throwable;

class ScholarshipPeriodForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Dönem')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('Başlık')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        DateTimePicker::make('opens_at')
                            ->label('Açılış')
                            ->required()
                            ->native(false)
                            ->seconds(false)
                            ->displayFormat('d.m.Y H:i'),
                        DateTimePicker::make('closes_at')
                            ->label('Kapanış')
                            ->required()
                            ->native(false)
                            ->seconds(false)
                            ->displayFormat('d.m.Y H:i')
                            ->after('opens_at')
                            ->rule(fn (Get $get, ?Model $record): Closure => self::noOverlap($get('opens_at'), $record))
                            ->helperText('Kapanış anında dönem kapanır; dönemler çakışamaz.'),
                    ]),
            ]);
    }

    private static function noOverlap(mixed $opensAt, ?Model $record): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($opensAt, $record): void {
            try {
                $from = Carbon::parse((string) $opensAt);
                $to = Carbon::parse((string) $value);
            } catch (Throwable) {
                return; // the required and date rules report an unreadable date
            }

            if (ScholarshipPeriod::overlapping($from, $to, $record?->getKey())->exists()) {
                $fail('Bu tarih aralığı başka bir burs dönemiyle çakışıyor.');
            }
        };
    }
}
