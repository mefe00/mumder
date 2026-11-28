<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Activities\ActivityResource;
use App\Filament\Resources\Activities\Tables\ActivitiesTable;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Activitylog\Models\Activity;

/**
 * The ten latest activity log entries. The properties (old and new values) are never shown here.
 */
class LatestActivityWidget extends TableWidget
{
    protected static ?int $sort = 40;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return ActivityResource::canViewAny();
    }

    public function mount(): void
    {
        abort_unless(static::canView(), 403);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Son işlemler')
            ->query(fn (): Builder => Activity::query()->with('causer')->latest('id')->limit(10))
            ->columns([
                TextColumn::make('created_at')
                    ->label('Zaman')
                    ->dateTime('d.m.Y H:i:s', 'Europe/Istanbul'),
                TextColumn::make('causer.name')
                    ->label('Kullanıcı')
                    ->placeholder('Sistem'),
                TextColumn::make('description')
                    ->label('Olay')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => ActivitiesTable::EVENT_LABELS[$state] ?? (string) $state),
                TextColumn::make('subject_type')
                    ->label('Kayıt türü')
                    ->formatStateUsing(fn (?string $state): string => $state === null ? '—' : ActivitiesTable::subjectTypeLabel($state)),
            ])
            ->paginated(false)
            ->emptyStateHeading('Henüz işlem kaydı yok');
    }
}
