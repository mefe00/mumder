<?php

namespace App\Filament\Resources\Activities\Schemas;

use App\Filament\Resources\Activities\Tables\ActivitiesTable;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Spatie\Activitylog\Models\Activity;

class ActivityInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('İşlem')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('created_at')->label('Tarih')->dateTime('d.m.Y H:i:s'),
                        TextEntry::make('causer.name')->label('Kullanıcı')->placeholder('Sistem'),
                        TextEntry::make('event')
                            ->label('Olay')
                            ->badge()
                            ->formatStateUsing(fn (?string $state): string => ActivitiesTable::EVENT_LABELS[$state] ?? (string) $state),
                        TextEntry::make('subject')
                            ->label('Kayıt')
                            ->state(fn (Activity $record): string => ActivitiesTable::subjectLabel($record)),
                    ]),
                Section::make('Ayrıntılar')
                    ->visible(fn (Activity $record): bool => self::details($record) !== [])
                    ->schema([
                        RepeatableEntry::make('details')
                            ->hiddenLabel()
                            ->state(fn (Activity $record): array => self::details($record))
                            ->table([
                                TableColumn::make('Bilgi'),
                                TableColumn::make('Değer'),
                            ])
                            ->schema([
                                TextEntry::make('label'),
                                TextEntry::make('value'),
                            ]),
                    ]),
                Section::make('Değişen alanlar')
                    ->schema([
                        RepeatableEntry::make('changes')
                            ->hiddenLabel()
                            ->state(fn (Activity $record): array => self::changes($record))
                            ->table([
                                TableColumn::make('Alan'),
                                TableColumn::make('Önce'),
                                TableColumn::make('Sonra'),
                            ])
                            ->schema([
                                TextEntry::make('field'),
                                TextEntry::make('old')->placeholder('—'),
                                TextEntry::make('new')->placeholder('—'),
                            ]),
                    ]),
            ]);
    }

    /**
     * Field, previous value and new value for every attribute the activity recorded.
     *
     * @return array<int, array{field: string, old: ?string, new: ?string}>
     */
    public static function changes(Activity $activity): array
    {
        /** @var array<string, mixed> $new */
        $new = (array) $activity->properties->get('attributes', []);
        /** @var array<string, mixed> $old */
        $old = (array) $activity->properties->get('old', []);

        $rows = [];

        foreach (array_unique([...array_keys($old), ...array_keys($new)]) as $field) {
            $rows[] = [
                'field' => (string) $field,
                'old' => self::stringify($old[$field] ?? null),
                'new' => self::stringify($new[$field] ?? null),
            ];
        }

        return $rows;
    }

    /**
     * Property keys of the events that are not attribute changes (viewed fields, export row count,
     * permission and role changes), with Turkish labels. Only names and counts are ever stored there.
     *
     * @var array<string, string>
     */
    public const DETAIL_LABELS = [
        'fields' => 'Alanlar',
        'rows' => 'Satır sayısı',
        'resource' => 'Kaynak',
        'media_id' => 'Dosya no',
        'collection_name' => 'Dosya grubu',
        'added' => 'Eklenen izinler',
        'removed' => 'Çıkarılan izinler',
        'old_roles' => 'Önceki roller',
        'new_roles' => 'Yeni roller',
    ];

    /**
     * @return array<int, array{label: string, value: string}>
     */
    public static function details(Activity $activity): array
    {
        $rows = [];

        foreach ($activity->properties as $key => $value) {
            if (in_array($key, ['attributes', 'old'], true)) {
                continue;
            }

            $rows[] = [
                'label' => self::DETAIL_LABELS[$key] ?? (string) $key,
                'value' => is_array($value) ? ($value === [] ? '—' : implode(', ', array_map(self::stringify(...), $value))) : (string) self::stringify($value),
            ];
        }

        return $rows;
    }

    private static function stringify(mixed $value): ?string
    {
        return match (true) {
            $value === null => null,
            is_bool($value) => $value ? 'Evet' : 'Hayır',
            is_scalar($value) => (string) $value,
            default => (string) json_encode($value, JSON_UNESCAPED_UNICODE),
        };
    }
}
