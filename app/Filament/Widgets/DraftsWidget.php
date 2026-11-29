<?php

namespace App\Filament\Widgets;

use App\Enums\PublishStatus;
use App\Filament\Resources\AlumniStories\AlumniStoryResource;
use App\Filament\Resources\Events\EventResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Tables\StatusColumn;
use Filament\Resources\Resource as FilamentResource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The ten most recently updated drafts and scheduled records across news, events, pages,
 * alumni stories and projects, limited to the types the user may list. Each resource's own query is used,
 * so its scope (for example the scholarship-only page scope) applies here as well.
 */
class DraftsWidget extends TableWidget
{
    protected static ?int $sort = 30;

    protected int|string|array $columnSpan = 'full';

    private const LIMIT = 10;

    private const STATE_LABELS = [
        'draft' => 'Taslak',
        'scheduled' => 'Zamanlanmış',
    ];

    private const STATE_COLORS = [
        'draft' => 'gray',
        'scheduled' => 'warning',
    ];

    /**
     * @return array<int, class-string<FilamentResource>>
     */
    private static function resources(): array
    {
        return [PostResource::class, EventResource::class, PageResource::class, AlumniStoryResource::class, ProjectResource::class];
    }

    public static function canView(): bool
    {
        return collect(self::resources())->contains(fn (string $resource): bool => $resource::canViewAny());
    }

    public function mount(): void
    {
        abort_unless(static::canView(), 403);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Taslaklar ve zamanlanmış kayıtlar')
            ->records(fn (): Collection => self::drafts())
            ->columns([
                TextColumn::make('type')
                    ->label('Tür'),
                TextColumn::make('title')
                    ->label('Başlık')
                    ->limit(60),
                TextColumn::make('state')
                    ->label('Durum')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => self::STATE_LABELS[$state] ?? $state)
                    ->color(fn (string $state): string => self::STATE_COLORS[$state] ?? 'gray'),
                TextColumn::make('updated_at')
                    ->label('Güncelleme')
                    ->dateTime('d.m.Y H:i', 'Europe/Istanbul'),
            ])
            ->recordUrl(fn (array $record): string => $record['url'])
            ->paginated(false)
            ->emptyStateHeading('Taslak yok');
    }

    /**
     * @return Collection<string, array<string, mixed>>
     */
    private static function drafts(): Collection
    {
        return collect(self::resources())
            ->filter(fn (string $resource): bool => $resource::canViewAny())
            ->flatMap(fn (string $resource): array => self::fromResource($resource))
            ->sortByDesc('updated_at')
            ->take(self::LIMIT)
            ->values()
            ->mapWithKeys(fn (array $row): array => [$row['key'] => $row]);
    }

    /**
     * @param  class-string<FilamentResource>  $resource
     * @return list<array<string, mixed>>
     */
    private static function fromResource(string $resource): array
    {
        $records = $resource::getEloquentQuery()
            ->where(fn (Builder $query) => $query
                ->where('status', PublishStatus::Draft->value)
                ->orWhere(fn (Builder $scheduled) => $scheduled
                    ->where('status', PublishStatus::Published->value)
                    ->where('published_at', '>', now())))
            ->latest('updated_at')
            ->limit(self::LIMIT)
            ->get();

        $rows = [];

        foreach ($records as $record) {
            $rows[] = [
                'key' => $record::class.':'.$record->getKey(),
                'type' => $resource::getModelLabel(),
                'title' => $record->getAttribute('title') ?? $record->getAttribute('name'),
                'state' => StatusColumn::stateFor($record),
                'updated_at' => $record->getAttribute('updated_at'),
                'url' => $resource::canEdit($record)
                    ? $resource::getUrl('edit', ['record' => $record])
                    : $resource::getUrl('view', ['record' => $record]),
            ];
        }

        return $rows;
    }
}
