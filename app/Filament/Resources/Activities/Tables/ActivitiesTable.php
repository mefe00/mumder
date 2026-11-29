<?php

namespace App\Filament\Resources\Activities\Tables;

use App\Models\User;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Activitylog\Models\Activity;

class ActivitiesTable
{
    public const EVENT_LABELS = [
        'created' => 'Oluşturuldu',
        'updated' => 'Güncellendi',
        'deleted' => 'Silindi',
        'restored' => 'Geri alındı',
        'viewed' => 'Görüntülendi',
        'revealed' => 'Gizli alan gösterildi',
        'exported' => 'Dışa aktarıldı',
        'downloaded' => 'Dosya indirildi',
        'permissions_synced' => 'İzinler değiştirildi',
        'roles_synced' => 'Roller değiştirildi',
    ];

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('causer'))
            ->columns([
                TextColumn::make('created_at')
                    ->label('Tarih')
                    ->dateTime('d.m.Y H:i:s')
                    ->sortable(),
                TextColumn::make('causer.name')
                    ->label('Kullanıcı')
                    ->placeholder('Sistem'),
                TextColumn::make('event')
                    ->label('Olay')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => self::EVENT_LABELS[$state] ?? (string) $state),
                TextColumn::make('subject')
                    ->label('Kayıt')
                    ->state(fn (Activity $record): string => self::subjectLabel($record)),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('causer_id')
                    ->label('Kullanıcı')
                    ->options(fn (): array => User::query()->orderBy('name')->pluck('name', 'id')->all()),
                SelectFilter::make('subject_type')
                    ->label('Kayıt türü')
                    ->options(fn (): array => Activity::query()
                        ->whereNotNull('subject_type')
                        ->distinct()
                        ->pluck('subject_type')
                        ->mapWithKeys(fn (string $type): array => [$type => self::subjectTypeLabel($type)])
                        ->all()),
                Filter::make('created_at')
                    ->label('Tarih aralığı')
                    ->schema([
                        DatePicker::make('from')->label('Başlangıç'),
                        DatePicker::make('until')->label('Bitiş'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, string $date): Builder => $q->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, string $date): Builder => $q->whereDate('created_at', '<=', $date))),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }

    public static function subjectLabel(Activity $activity): string
    {
        if ($activity->subject_type === null) {
            return '—';
        }

        return self::subjectTypeLabel($activity->subject_type).' #'.$activity->subject_id;
    }

    /**
     * Turkish name of a logged model: the model label of its Filament resource when one exists,
     * otherwise the class basename.
     */
    public static function subjectTypeLabel(string $type): string
    {
        foreach (Filament::getResources() as $resource) {
            if ($resource::getModel() === $type) {
                return $resource::getModelLabel();
            }
        }

        return class_basename($type);
    }
}
