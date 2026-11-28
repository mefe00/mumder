<?php

namespace App\Filament\Resources\Boards\RelationManagers;

use App\Filament\Resources\Boards\Schemas\MembershipFields;
use App\Models\Person;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MembersRelationManager extends RelationManager
{
    protected static string $relationship = 'members';

    protected static ?string $title = 'Üyeler';

    protected static ?string $modelLabel = 'üye';

    protected static ?string $pluralModelLabel = 'üyeler';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('person_id')
                ->label('Kişi')
                ->relationship('person', 'name', fn (Builder $query) => $query->whereNull('people.deleted_at'))
                ->getOptionLabelUsing(fn (mixed $value): ?string => $value === null ? null : Person::withTrashed()->whereKey($value)->value('name'))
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
                    RichEditor::make('bio')
                        ->label('Biyografi')
                        ->disableToolbarButtons(['codeBlock', 'attachFiles']),
                ]),
            ...MembershipFields::common(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('role')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('person'))
            ->columns([
                TextColumn::make('person.name')
                    ->label('Kişi')
                    ->searchable(),
                TextColumn::make('role')
                    ->label('Görev'),
                IconColumn::make('is_chair')
                    ->label('Başkan')
                    ->boolean(),
                TextColumn::make('term_start')
                    ->label('Dönem başlangıcı')
                    ->placeholder('-')
                    ->numeric(thousandsSeparator: ''),
                TextColumn::make('term_end')
                    ->label('Dönem bitişi')
                    ->placeholder('Devam ediyor')
                    ->numeric(thousandsSeparator: ''),
            ])
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
