<?php

namespace App\Filament\Resources\FormSubmissions\Schemas;

use App\Enums\FormSubmissionType;
use App\Forms\Submissions\ContactData;
use App\Forms\Submissions\DonationPledgeData;
use App\Models\FormSubmission;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Read-only view: the submitted fields as a labelled list, then the handling state. The IP hash is not shown.
 */
class FormSubmissionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $fields = [];

        foreach (FormSubmissionType::cases() as $type) {
            foreach (FormSubmission::labelsFor($type) as $key => $label) {
                $fields[$key] ??= ['label' => $label, 'types' => []];
                $fields[$key]['types'][] = $type;
            }
        }

        return $schema
            ->columns(1)
            ->components([
                Section::make('Başvuru')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('type')->label('Tür')->badge(),
                        TextEntry::make('created_at')->label('Tarih')->dateTime('d.m.Y H:i'),
                        TextEntry::make('consentText.version')
                            ->label('Aydınlatma metni sürümü')
                            ->placeholder('-'),
                        TextEntry::make('consented_at')->label('Onay tarihi')->dateTime('d.m.Y H:i'),
                        TextEntry::make('retention_until')
                            ->label('Saklama bitişi')
                            ->date('d.m.Y')
                            ->placeholder('Belirlenmedi'),
                    ]),
                Section::make('Gönderilen bilgiler')
                    ->columns(2)
                    ->schema(array_map(
                        fn (string $key, array $field): TextEntry => TextEntry::make("data.{$key}")
                            ->label($field['label'])
                            ->placeholder('-')
                            ->formatStateUsing(fn (mixed $state): string => self::format($key, $state))
                            ->visible(fn (FormSubmission $record): bool => in_array($record->type, $field['types'], true))
                            ->columnSpan($key === 'message' ? 2 : 1)
                            ->extraAttributes(['class' => 'whitespace-pre-line']),
                        array_keys($fields),
                        $fields,
                    )),
                Section::make('İşlem')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('status')->label('Durum')->badge(),
                        TextEntry::make('assignee.name')->label('Atanan')->placeholder('-'),
                        TextEntry::make('internal_note')
                            ->label('İç not')
                            ->placeholder('-')
                            ->columnSpan(2),
                    ]),
            ]);
    }

    private static function format(string $key, mixed $state): string
    {
        return match ($key) {
            'subject' => ContactData::SUBJECTS[$state] ?? (string) $state,
            'period' => DonationPledgeData::PERIODS[$state] ?? (string) $state,
            'hide_name' => $state ? 'Evet' : 'Hayır',
            default => is_scalar($state) ? (string) $state : '',
        };
    }
}
