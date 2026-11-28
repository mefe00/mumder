<?php

namespace App\Filament\Resources\People\RelationManagers;

use App\Filament\Resources\Boards\Schemas\MembershipFields;
use App\Models\Board;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MembershipsRelationManager extends RelationManager
{
    protected static string $relationship = 'memberships';

    protected static ?string $title = 'Görevler';

    protected static ?string $modelLabel = 'görev';

    protected static ?string $pluralModelLabel = 'görevler';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('board_id')
                ->label('Kurul')
                ->options(fn (): array => Board::query()->ordered()->pluck('name', 'id')->all())
                ->searchable()
                ->required(),
            ...MembershipFields::common(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('role')
            ->columns([
                TextColumn::make('board.name')
                    ->label('Kurul')
                    ->sortable(),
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
