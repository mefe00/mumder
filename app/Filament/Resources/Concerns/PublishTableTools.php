<?php

namespace App\Filament\Resources\Concerns;

use App\Enums\PublishStatus;
use Filament\Actions\BulkAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Table pieces shared by resources whose models use the Publishable trait.
 */
final class PublishTableTools
{
    /**
     * Filter on the publish state: draft, scheduled (published with a future date) or published.
     *
     * Mirrors Publishable::publishState(), including "published without a date" counting as draft.
     */
    public static function stateFilter(): SelectFilter
    {
        return SelectFilter::make('status')
            ->label('Durum')
            ->options([
                'draft' => 'Taslak',
                'scheduled' => 'Zamanlanmış',
                'published' => 'Yayında',
            ])
            ->query(function (Builder $query, array $data): Builder {
                $status = PublishStatus::Published->value;

                return match ($data['value'] ?? null) {
                    'draft' => $query->where(fn (Builder $query) => $query
                        ->where('status', '!=', $status)
                        ->orWhereNull('published_at')),
                    'scheduled' => $query->where('status', $status)->where('published_at', '>', now()),
                    'published' => $query->where('status', $status)->where('published_at', '<=', now()),
                    default => $query,
                };
            });
    }

    /**
     * Bulk "publish" and "back to draft"; both need "{resource}.publish" on every record.
     *
     * @return array<int, BulkAction>
     */
    public static function bulkActions(string $resource): array
    {
        $canPublish = static fn (): bool => (bool) auth()->user()?->can("{$resource}.publish");

        return [
            BulkAction::make('publish')
                ->label('Yayınla')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->requiresConfirmation()
                ->visible($canPublish)
                ->authorizeIndividualRecords('publish')
                ->action(fn (Collection $records) => self::setStatus($records, PublishStatus::Published))
                ->deselectRecordsAfterCompletion(),
            BulkAction::make('unpublish')
                ->label('Taslağa al')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('gray')
                ->requiresConfirmation()
                ->visible($canPublish)
                ->authorizeIndividualRecords('publish')
                ->action(fn (Collection $records) => self::setStatus($records, PublishStatus::Draft))
                ->deselectRecordsAfterCompletion(),
        ];
    }

    /**
     * Trashed records are never touched, and records already in the target status are left as they are
     * (so re-publishing keeps the original publication date).
     *
     * @param  Collection<int, Model>  $records
     */
    private static function setStatus(Collection $records, PublishStatus $status): void
    {
        $records
            ->reject(fn (Model $record): bool => (method_exists($record, 'trashed') && $record->trashed())
                || $record->getAttribute('status') === $status)
            ->each(fn (Model $record) => $record->update(['status' => $status]));
    }
}
