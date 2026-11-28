<?php

namespace App\Filament\Resources\ScholarshipApplications\Schemas;

use App\Filament\Concerns\ApplicationTableParts as Parts;
use App\Http\Controllers\PrivateMediaController;
use App\Models\ScholarshipApplication;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Number;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Read-only view. Encrypted fields show as a mask; the IP hash is not shown at all.
 * Documents are listed by name and downloaded through the signed private-media route.
 */
class ScholarshipApplicationInfolist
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
                        TextEntry::make('internal_note')->label('İç not')->placeholder('-')->columnSpan(2),
                    ]),
            ]);
    }

    /**
     * The applicant's own data, statement and documents, shared with the edit form.
     *
     * @return array<int, Section>
     */
    public static function details(): array
    {
        return [
            Section::make('Başvuru')
                ->columns(2)
                ->schema([
                    Parts::entry('period.title', 'Dönem'),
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
                    Parts::maskedEntry('phone', 'Telefon'),
                    Parts::maskedEntry('national_id', 'T.C. kimlik no'),
                    Parts::maskedEntry('birth_date', 'Doğum tarihi'),
                ]),
            Section::make('Okul')
                ->columns(2)
                ->schema([
                    Parts::entry('faculty', 'Fakülte'),
                    Parts::entry('department', 'Bölüm'),
                    Parts::entry('class_year', 'Sınıf'),
                    Parts::entry('gpa', 'Not ortalaması'),
                    Parts::entry('student_number', 'Öğrenci no'),
                ]),
            Section::make('Aile ve gelir')
                ->columns(2)
                ->schema([
                    Parts::maskedEntry('address', 'Adres')->columnSpan(2),
                    Parts::maskedEntry('family_monthly_income', 'Ailenin aylık geliri'),
                    Parts::maskedEntry('household_size', 'Hane halkı sayısı'),
                    Parts::maskedEntry('family_details', 'Aile bilgileri')->columnSpan(2),
                ]),
            Section::make('Diğer burslar')
                ->columns(2)
                ->schema([
                    Parts::entry('has_other_scholarship', 'Başka burs alıyor')
                        ->formatStateUsing(fn (mixed $state): string => $state ? 'Evet' : 'Hayır'),
                    Parts::maskedEntry('other_scholarship_details', 'Diğer burs bilgileri'),
                ]),
            Section::make('Başvuru metni')
                ->schema([
                    Parts::entry('statement', 'Başvuru metni')
                        ->hiddenLabel()
                        ->extraAttributes(['class' => 'whitespace-pre-line']),
                ]),
            Section::make('Belgeler')
                ->schema([
                    TextEntry::make('no_documents')
                        ->hiddenLabel()
                        ->state('Belge yüklenmemiş.')
                        ->visible(fn (ScholarshipApplication $record): bool => $record->getMedia('documents')->isEmpty()),
                    Actions::make(fn (ScholarshipApplication $record): array => $record->getMedia('documents')
                        ->map(fn (Media $media): Action => self::downloadAction($media))
                        ->all())
                        ->key('documents')
                        ->visible(fn (ScholarshipApplication $record): bool => $record->getMedia('documents')->isNotEmpty()),
                ]),
        ];
    }

    /**
     * The link is signed when the button is pressed, not when the page renders, so it never expires
     * while the page stays open.
     */
    private static function downloadAction(Media $media): Action
    {
        return Action::make("download_{$media->getKey()}")
            ->label("{$media->file_name} (".Number::fileSize($media->size).')')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->visible(fn (ScholarshipApplication $record): bool => Gate::allows('view', $record))
            ->action(fn ($livewire) => $livewire->redirect(PrivateMediaController::urlFor($media)));
    }
}
