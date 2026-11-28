<?php

namespace App\Filament\Exports;

use App\Models\FormSubmission;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Number;

/**
 * Contact and donation pledge export (CSV and XLSX). The IP hash is never exported.
 * Text coming from the public is neutralised against spreadsheet formula injection.
 */
class FormSubmissionExporter extends Exporter
{
    protected static ?string $model = FormSubmission::class;

    /**
     * @return array<int, ExportColumn>
     */
    public static function getColumns(): array
    {
        return [
            ExportColumn::make('id')->label('Kayıt no'),
            ExportColumn::make('type')
                ->label('Tür')
                ->state(fn (FormSubmission $record): string => $record->type->getLabel()),
            self::dataColumn('name', 'Ad soyad'),
            ExportColumn::make('email')
                ->label('E-posta')
                ->formatStateUsing(fn (?string $state): string => self::safe($state)),
            self::dataColumn('phone', 'Telefon'),
            self::dataColumn('subject', 'Konu'),
            self::dataColumn('amount', 'Tutar'),
            self::dataColumn('period', 'Periyot'),
            self::dataColumn('project', 'Proje'),
            self::dataColumn('message', 'Mesaj'),
            ExportColumn::make('hide_name')
                ->label('Adı gizli')
                ->state(fn (FormSubmission $record): string => data_get($record->data, 'hide_name') ? 'Evet' : ''),
            ExportColumn::make('status')
                ->label('Durum')
                ->state(fn (FormSubmission $record): string => $record->status->getLabel()),
            ExportColumn::make('assignee.name')
                ->label('Atanan')
                ->formatStateUsing(fn (?string $state): string => self::safe($state)),
            ExportColumn::make('internal_note')
                ->label('İç not')
                ->formatStateUsing(fn (?string $state): string => self::safe($state)),
            ExportColumn::make('created_at')->label('Tarih'),
            ExportColumn::make('consented_at')->label('Onay tarihi'),
            ExportColumn::make('retention_until')->label('Saklama bitişi'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        return Number::format($export->successful_rows).' kayıt dışa aktarıldı.';
    }

    private static function dataColumn(string $key, string $label): ExportColumn
    {
        return ExportColumn::make("data_{$key}")
            ->label($label)
            ->state(fn (FormSubmission $record): string => self::safe(data_get($record->data, $key)));
    }

    /**
     * A cell that starts with = + - @ (or a control character) would run as a formula in a spreadsheet.
     */
    private static function safe(mixed $value): string
    {
        $text = is_scalar($value) ? (string) $value : '';

        return preg_match('/^[=+\-@\t\r]/', $text) === 1 ? "'".$text : $text;
    }
}
