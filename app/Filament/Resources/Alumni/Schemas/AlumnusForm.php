<?php

namespace App\Filament\Resources\Alumni\Schemas;

use App\Models\Person;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class AlumnusForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Kişi')
                    ->description('Fotoğraf, ad ve biyografi kişi kaydından gelir.')
                    ->schema([
                        Select::make('person_id')
                            ->label('Kişi')
                            ->relationship(
                                'person',
                                'name',
                                fn (Builder $query, ?Model $record) => $query->where(
                                    fn (Builder $query) => $query
                                        ->whereNull('people.deleted_at')
                                        ->when($record?->getAttribute('person_id'), fn (Builder $query, $personId) => $query->orWhere('people.id', $personId)),
                                ),
                            )
                            ->searchable()
                            ->preload()
                            ->required()
                            ->unique('alumni', 'person_id', ignoreRecord: true)
                            ->validationMessages(['unique' => 'Bu kişi zaten mezun olarak kayıtlı (çöp kutusundakiler dahil).'])
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->label('Ad Soyad')
                                    ->required()
                                    ->maxLength(191),
                                TextInput::make('title')
                                    ->label('Unvan')
                                    ->maxLength(191),
                            ])
                            ->createOptionAction(fn (Action $action) => $action->visible(fn (): bool => Gate::allows('create', Person::class)))
                            ->createOptionUsing(function (array $data): int {
                                Gate::authorize('create', Person::class);

                                return Person::create($data)->getKey();
                            }),
                    ]),
                Section::make('Mezuniyet')
                    ->columns(2)
                    ->schema([
                        TextInput::make('faculty')
                            ->label('Fakülte')
                            ->maxLength(191),
                        TextInput::make('department')
                            ->label('Bölüm')
                            ->maxLength(191),
                        TextInput::make('graduation_year')
                            ->label('Mezuniyet yılı')
                            ->integer()
                            ->minValue(1900)
                            ->maxValue(fn (): int => now()->year),
                        TextInput::make('current_position')
                            ->label('Güncel görev')
                            ->maxLength(255),
                        Toggle::make('is_featured')
                            ->label('Öne çıkan')
                            ->helperText('Öne çıkan mezunlar sitedeki ızgarada gösterilir.')
                            ->inline(false),
                    ]),
            ]);
    }
}
