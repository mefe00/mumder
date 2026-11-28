<?php

namespace App\Filament\Exports;

use App\Filament\Exports\Concerns\NeutralisesFormulas;
use App\Models\ScholarshipApplication;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Number;

/**
 * Scholarship application export (CSV and XLSX). Encrypted fields (contact, identity, address,
 * family and income data), the statement, the IP hash and the internal note are never exported.
 * Text from the public is neutralised against spreadsheet formula injection.
 */
class ScholarshipApplicationExporter extends Exporter
{
    use NeutralisesFormulas;

    protected static ?string $model = ScholarshipApplication::class;

    /**
     * @return array<int, ExportColumn>
     */
    public static function getColumns(): array
    {
        return [
            ExportColumn::make('id')->label('Kayıt no'),
            self::text('first_name', 'Ad'),
            self::text('last_name', 'Soyad'),
            self::text('email', 'E-posta'),
            self::text('faculty', 'Fakülte'),
            self::text('department', 'Bölüm'),
            ExportColumn::make('class_year')->label('Sınıf'),
            ExportColumn::make('gpa')->label('Not ortalaması'),
            self::text('period.title', 'Dönem'),
            ExportColumn::make('status')
                ->label('Durum')
                ->state(fn (ScholarshipApplication $record): string => $record->status->getLabel()),
            self::text('assignee.name', 'Atanan'),
            ExportColumn::make('created_at')->label('Tarih'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        return Number::format($export->successful_rows).' kayıt dışa aktarıldı.';
    }

    private static function text(string $name, string $label): ExportColumn
    {
        return ExportColumn::make($name)
            ->label($label)
            ->formatStateUsing(fn (mixed $state): string => self::safe($state));
    }
}
