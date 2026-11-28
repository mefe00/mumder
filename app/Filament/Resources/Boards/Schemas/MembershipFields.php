<?php

namespace App\Filament\Resources\Boards\Schemas;

use App\Models\BoardMember;
use Closure;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Role, chair flag and term fields shared by both membership relation managers.
 */
class MembershipFields
{
    /**
     * @return array<int, Component>
     */
    public static function common(): array
    {
        return [
            TextInput::make('role')
                ->label('Görev')
                ->placeholder('Başkan, Sayman, Üye...')
                ->required()
                ->maxLength(191),
            Toggle::make('is_chair')
                ->label('Başkan')
                ->inline(false),
            TextInput::make('term_start')
                ->label('Dönem başlangıç yılı')
                ->integer()
                ->minValue(1900)
                ->maxValue(2100),
            TextInput::make('term_end')
                ->label('Dönem bitiş yılı')
                ->helperText('Boş bırakılırsa görev devam ediyor demektir.')
                ->integer()
                ->minValue(1900)
                ->maxValue(2100)
                ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                    $start = $get('term_start');

                    if (filled($value) && filled($start) && (int) $value < (int) $start) {
                        $fail(BoardMember::termOrderMessage());
                    }
                }),
        ];
    }
}
