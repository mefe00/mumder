<?php

namespace App\Filament\Concerns;

use App\Enums\ApplicationStatus;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ExportAction;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Actions\Exports\Exporter;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

/**
 * Columns, filters and actions shared by every applicant-data table (form submissions,
 * membership and scholarship applications). Everything is generic over the permission
 * resource name ("form_submissions", "membership_applications", ...).
 */
final class ApplicationTableParts
{
    /** Shown instead of an encrypted value everywhere except inside the logged "Göster" modal. */
    public const MASK = '••••';

    /**
     * Status badge, assignee, date and retention end.
     *
     * @return array<int, TextColumn>
     */
    public static function columns(): array
    {
        return [
            TextColumn::make('status')
                ->label('Durum')
                ->badge()
                ->color(fn (ApplicationStatus $state): string => match ($state) {
                    ApplicationStatus::New => 'info',
                    ApplicationStatus::InProgress => 'warning',
                    ApplicationStatus::Done => 'success',
                    ApplicationStatus::Rejected => 'danger',
                })
                ->sortable(),
            TextColumn::make('assignee.name')
                ->label('Atanan')
                ->placeholder('-'),
            TextColumn::make('created_at')
                ->label('Tarih')
                ->dateTime('d.m.Y H:i')
                ->sortable(),
            TextColumn::make('notice_status')
                ->label('E-posta bildirimi')
                ->badge()
                ->formatStateUsing(fn (string $state): string => match ($state) {
                    'queued' => 'Sırada',
                    'sent' => 'Gönderildi',
                    'failed' => 'Gönderilemedi',
                    default => 'Alıcı ayarlanmamış',
                })
                ->color(fn (string $state): string => match ($state) {
                    'sent' => 'success',
                    'failed' => 'danger',
                    default => 'gray',
                }),
            TextColumn::make('retention_until')
                ->label('Saklama bitişi')
                ->date('d.m.Y')
                ->placeholder('Belirlenmedi')
                ->sortable()
                ->toggleable(),
        ];
    }

    /**
     * Status, assignee, date range and "assigned to me".
     *
     * @return array<int, SelectFilter|Filter>
     */
    public static function filters(): array
    {
        return [
            SelectFilter::make('status')
                ->label('Durum')
                ->options(ApplicationStatus::class),
            SelectFilter::make('assigned_to')
                ->label('Atanan kişi')
                ->relationship('assignee', 'name'),
            Filter::make('created_between')
                ->label('Tarih aralığı')
                ->schema([
                    Grid::make(2)->schema([
                        DatePicker::make('from')->label('Başlangıç'),
                        DatePicker::make('until')->label('Bitiş'),
                    ]),
                ])
                ->query(fn (Builder $query, array $data): Builder => $query
                    ->when($data['from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '>=', $date))
                    ->when($data['until'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '<=', $date))),
            Filter::make('mine')
                ->label('Bana atananlar')
                ->toggle()
                ->query(fn (Builder $query): Builder => $query->where('assigned_to', Auth::id())),
        ];
    }

    /**
     * "Durumu değiştir", "Ata" and "İç not". Each needs the update permission on the record.
     *
     * @return array<int, Action>
     */
    public static function recordActions(string $resource): array
    {
        return [
            Action::make('changeStatus')
                ->label('Durumu değiştir')
                ->icon(Heroicon::OutlinedArrowPath)
                ->authorize('update')
                ->fillForm(fn (Model $record): array => ['status' => $record->getAttribute('status')])
                ->schema([
                    Select::make('status')
                        ->label('Durum')
                        ->options(ApplicationStatus::class)
                        ->required()
                        ->native(false),
                ])
                ->action(function (Model $record, array $data): void {
                    $record->update(['status' => $data['status']]);

                    Notification::make()->success()->title('Durum güncellendi')->send();
                }),
            Action::make('assign')
                ->label('Ata')
                ->icon(Heroicon::OutlinedUserPlus)
                ->authorize('update')
                ->fillForm(fn (Model $record): array => ['assigned_to' => $record->getAttribute('assigned_to')])
                ->schema([
                    Select::make('assigned_to')
                        ->label('Atanan kişi')
                        ->options(fn (): array => self::assigneeOptions($resource))
                        ->searchable()
                        ->native(false)
                        ->placeholder('Atamayı kaldır'),
                ])
                ->action(function (Model $record, array $data): void {
                    $record->update(['assigned_to' => $data['assigned_to'] ?: null]);

                    Notification::make()->success()->title('Atama güncellendi')->send();
                }),
            Action::make('internalNote')
                ->label('İç not')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->authorize('update')
                ->fillForm(fn (Model $record): array => ['internal_note' => $record->getAttribute('internal_note')])
                ->schema([
                    Textarea::make('internal_note')
                        ->label('İç not')
                        ->helperText('Başvuru sahibine gösterilmez.')
                        ->rows(5)
                        ->maxLength(2000),
                ])
                ->action(function (Model $record, array $data): void {
                    $record->update(['internal_note' => filled($data['internal_note'] ?? null) ? $data['internal_note'] : null]);

                    Notification::make()->success()->title('Not kaydedildi')->send();
                }),
        ];
    }

    /**
     * Active users who may list the resource (the super admin included). The panel has a handful
     * of users, so checking each one through the gate is cheap and honours roles, direct permissions
     * and the super-admin bypass alike.
     *
     * @return array<int, string> user id => name
     */
    public static function assigneeOptions(string $resource): array
    {
        return User::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->filter(fn (User $user): bool => $user->can("{$resource}.view_any"))
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * CSV and XLSX export, shown only to users holding "{resource}.export". The export is
     * written to the activity log with its row count.
     *
     * @param  class-string<Exporter>  $exporter
     */
    public static function exportAction(string $resource, string $exporter): ExportAction
    {
        // The export job (sync queue) resets the auth guards, so the user is captured before it runs.
        $user = null;

        return ExportAction::make()
            ->exporter($exporter)
            ->formats([ExportFormat::Csv, ExportFormat::Xlsx])
            ->authorize(fn (): bool => Auth::user()?->can("{$resource}.export") ?? false)
            ->before(function () use (&$user): void {
                $user = Auth::user();
            })
            ->after(function ($livewire) use ($resource, &$user): void {
                $rows = $livewire instanceof HasTable
                    ? $livewire->getTableQueryForExport()->toBase()->getCountForPagination()
                    : null;

                self::logExported($resource, $rows, $user);
            });
    }

    /**
     * A read-only entry showing a stored value; also usable inside an edit form, where the value
     * must come from the record and not from the form state.
     */
    public static function entry(string $name, string $label): TextEntry
    {
        return TextEntry::make($name)
            ->label($label)
            ->state(fn (Model $record): mixed => data_get($record, $name))
            ->placeholder('-');
    }

    /**
     * An encrypted value, shown as the mask only. The decrypted value never reaches the page.
     */
    public static function maskedEntry(string $name, string $label): TextEntry
    {
        return TextEntry::make($name)
            ->label($label)
            ->state(fn (Model $record): ?string => filled($record->getAttribute($name)) ? self::MASK : null)
            ->placeholder('-');
    }

    /**
     * "Göster": one action per record that shows every masked field in a modal. Opening it is written
     * to the activity log with the field names only, never the values. Needs the policy's "reveal".
     *
     * @param  array<string, string>  $fields  attribute => label
     */
    public static function revealAction(array $fields): Action
    {
        return Action::make('reveal')
            ->label('Göster')
            ->icon(Heroicon::OutlinedEye)
            ->authorize('reveal')
            ->modalHeading('Gizli bilgiler')
            ->modalDescription('Bu bilgilere erişiminiz işlem kaydına yazılır.')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Kapat')
            ->mountUsing(fn (Model $record) => self::logRevealed($record, array_keys($fields)))
            ->modalContent(fn (Model $record): Htmlable => self::revealedContent($record, $fields));
    }

    /**
     * @param  array<int, string>  $fields
     */
    public static function logRevealed(Model $record, array $fields): void
    {
        activity()
            ->performedOn($record)
            ->causedBy(self::actor())
            ->withProperties(['fields' => $fields])
            ->event('revealed')
            ->log('revealed');
    }

    /**
     * @param  array<string, string>  $fields  attribute => label
     */
    private static function revealedContent(Model $record, array $fields): Htmlable
    {
        $rows = '';

        foreach ($fields as $attribute => $label) {
            $value = $record->getAttribute($attribute);
            $text = is_scalar($value) && filled($value) ? (string) $value : '-';

            $rows .= '<div><dt style="font-size:.875rem;font-weight:500;opacity:.7">'.e($label).'</dt>'
                .'<dd style="margin-top:.25rem;white-space:pre-line">'.e($text).'</dd></div>';
        }

        return new HtmlString('<dl style="display:grid;gap:1rem;padding:1rem 0">'.$rows.'</dl>');
    }

    public static function logViewed(Model $record): void
    {
        activity()
            ->performedOn($record)
            ->causedBy(self::actor())
            ->event('viewed')
            ->log('viewed');
    }

    public static function logExported(string $resource, ?int $rows, ?Authenticatable $user = null): void
    {
        activity()
            ->causedBy(self::actor($user))
            ->withProperties(['resource' => $resource, 'rows' => $rows])
            ->event('exported')
            ->log('exported');
    }

    private static function actor(?Authenticatable $user = null): ?Model
    {
        $actor = $user ?? Auth::user();

        return $actor instanceof Model ? $actor : null;
    }
}
