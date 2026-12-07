<?php

namespace App\Filament\Resources\ConsentTexts;

use App\Enums\NavigationGroup;
use App\Filament\Resources\ConsentTexts\Pages\CreateConsentText;
use App\Filament\Resources\ConsentTexts\Pages\EditConsentText;
use App\Filament\Resources\ConsentTexts\Pages\ListConsentTexts;
use App\Filament\Resources\ConsentTexts\Pages\ViewConsentText;
use App\Filament\Resources\ConsentTexts\Schemas\ConsentTextForm;
use App\Filament\Resources\ConsentTexts\Tables\ConsentTextsTable;
use App\Models\ConsentText;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Versioned KVKK texts. A published version is read-only: to change it, "Yeni sürüm oluştur"
 * makes a draft copy with the next version number. Texts cannot be deleted.
 */
class ConsentTextResource extends Resource
{
    protected static ?string $model = ConsentText::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::System;

    protected static ?int $navigationSort = 20;

    protected static ?string $modelLabel = 'KVKK metni';

    protected static ?string $pluralModelLabel = 'KVKK Metinleri';

    public static function form(Schema $schema): Schema
    {
        return ConsentTextForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ConsentTextsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListConsentTexts::route('/'),
            'create' => CreateConsentText::route('/create'),
            'view' => ViewConsentText::route('/{record}'),
            'edit' => EditConsentText::route('/{record}/edit'),
        ];
    }

    /**
     * Only drafts can be edited.
     */
    public static function canEdit(Model $record): bool
    {
        return $record instanceof ConsentText && ! $record->isPublished() && parent::canEdit($record);
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function publishAction(): Action
    {
        return Action::make('publish')
            ->label('Yayınla')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->requiresConfirmation()
            ->modalDescription('Yayınlanan sürüm bir daha değiştirilemez ve silinemez.')
            ->authorize('update')
            ->visible(fn (ConsentText $record): bool => ! $record->isPublished())
            ->action(function (ConsentText $record): void {
                if (($issue = $record->publicationIssue()) !== null) {
                    Notification::make()->warning()->title('Metin yayınlanamadı')->body($issue)->send();

                    return;
                }

                $record->publish();

                Notification::make()->success()->title('Metin yayınlandı')->send();
            });
    }

    public static function newVersionAction(): Action
    {
        return Action::make('newVersion')
            ->label('Yeni sürüm oluştur')
            ->icon(Heroicon::OutlinedDocumentDuplicate)
            ->authorize('create')
            ->visible(fn (ConsentText $record): bool => $record->isPublished())
            ->action(function (ConsentText $record, $livewire): void {
                $draft = $record->createNewVersion();

                Notification::make()->success()->title("Sürüm {$draft->version} taslağı oluşturuldu")->send();

                $livewire->redirect(static::getUrl('edit', ['record' => $draft]));
            });
    }
}
