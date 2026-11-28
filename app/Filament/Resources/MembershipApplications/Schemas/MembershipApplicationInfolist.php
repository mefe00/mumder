<?php

namespace App\Filament\Resources\MembershipApplications\Schemas;

use App\Filament\Concerns\ApplicationTableParts as Parts;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Read-only view. Encrypted fields show as a mask; the IP hash is not shown at all.
 */
class MembershipApplicationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                ...self::details(),
                Section::make('İşlem')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('status')->label('Durum')->badge(),
                        TextEntry::make('assignee.name')->label('Atanan')->placeholder('-'),
                        TextEntry::make('approved_at')->label('Onay tarihi')->dateTime('d.m.Y H:i')->placeholder('-'),
                        TextEntry::make('member_number')->label('Üye no')->placeholder('-'),
                        TextEntry::make('internal_note')->label('İç not')->placeholder('-')->columnSpan(2),
                    ]),
            ]);
    }

    /**
     * The applicant's own data and the intake details, shared with the edit form.
     *
     * @return array<int, Section>
     */
    public static function details(): array
    {
        return [
            Section::make('Başvuru')
                ->columns(2)
                ->schema([
                    Parts::entry('created_at', 'Tarih')->dateTime('d.m.Y H:i'),
                    Parts::entry('consentText.version', 'Aydınlatma metni sürümü'),
                    Parts::entry('consented_at', 'Onay tarihi (aydınlatma)')->dateTime('d.m.Y H:i'),
                    Parts::entry('retention_until', 'Saklama bitişi')->date('d.m.Y')->placeholder('Belirlenmedi'),
                ]),
            Section::make('Kişisel bilgiler')
                ->columns(2)
                ->schema([
                    Parts::entry('first_name', 'Ad'),
                    Parts::entry('last_name', 'Soyad'),
                    Parts::entry('email', 'E-posta'),
                    Parts::entry('birth_year', 'Doğum yılı'),
                    Parts::maskedEntry('phone', 'Telefon'),
                    Parts::maskedEntry('national_id', 'T.C. kimlik no'),
                ]),
            Section::make('Okul')
                ->columns(2)
                ->schema([
                    Parts::entry('faculty', 'Fakülte'),
                    Parts::entry('department', 'Bölüm'),
                    Parts::entry('graduation_year', 'Mezuniyet yılı'),
                    Parts::entry('student_number', 'Öğrenci no'),
                ]),
            Section::make('İş ve adres')
                ->columns(2)
                ->schema([
                    Parts::entry('profession', 'Meslek'),
                    Parts::entry('organization', 'Kurum'),
                    Parts::entry('city', 'Şehir'),
                    Parts::entry('country', 'Ülke'),
                    Parts::maskedEntry('address', 'Adres')->columnSpan(2),
                    Parts::entry('wants_newsletter', 'Bülten istiyor')
                        ->formatStateUsing(fn (mixed $state): string => $state ? 'Evet' : 'Hayır'),
                ]),
        ];
    }
}
