<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Events\EventResource;
use App\Models\Event;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * The next five published events that have not ended.
 */
class UpcomingEventsWidget extends TableWidget
{
    protected static ?int $sort = 20;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return EventResource::canViewAny();
    }

    public function mount(): void
    {
        abort_unless(static::canView(), 403);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Yaklaşan etkinlikler')
            ->query(fn (): Builder => Event::query()->upcoming()->limit(5))
            ->columns([
                TextColumn::make('title')
                    ->label('Başlık')
                    ->limit(60),
                TextColumn::make('starts_at')
                    ->label('Tarih')
                    ->dateTime('d.m.Y H:i', 'Europe/Istanbul'),
                TextColumn::make('location')
                    ->label('Yer')
                    ->placeholder('-')
                    ->limit(40),
            ])
            ->recordUrl(fn (Event $record): string => EventResource::canEdit($record)
                ? EventResource::getUrl('edit', ['record' => $record])
                : EventResource::getUrl('view', ['record' => $record]))
            ->paginated(false)
            ->emptyStateHeading('Yaklaşan etkinlik yok');
    }
}
