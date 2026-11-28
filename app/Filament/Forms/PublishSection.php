<?php

namespace App\Filament\Forms;

use App\Enums\PublishStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;

class PublishSection
{
    /**
     * @param  string  $resource  Permission resource name, e.g. "posts" (checks "posts.publish").
     */
    public static function make(string $resource): Section
    {
        $canPublish = static fn (): bool => (bool) auth()->user()?->can("{$resource}.publish");

        return Section::make('Yayın')
            ->schema([
                Select::make('status')
                    ->label('Durum')
                    ->options(function (?string $state) use ($canPublish): array {
                        if ($canPublish()) {
                            return collect(PublishStatus::cases())
                                ->mapWithKeys(fn (PublishStatus $status): array => [$status->value => $status->getLabel()])
                                ->all();
                        }

                        // Without the publish permission only drafts may be saved;
                        // an already published record keeps showing its current state.
                        $allowed = [PublishStatus::Draft];

                        if (($current = PublishStatus::tryFrom((string) $state)) !== null && ! in_array($current, $allowed, true)) {
                            $allowed[] = $current;
                        }

                        return collect($allowed)
                            ->mapWithKeys(fn (PublishStatus $status): array => [$status->value => $status->getLabel()])
                            ->all();
                    })
                    ->default(PublishStatus::Draft->value)
                    ->required()
                    ->native(false)
                    ->disabled(fn (): bool => ! $canPublish()),
                DateTimePicker::make('published_at')
                    ->label('Yayın tarihi')
                    ->seconds(false)
                    ->helperText('Gelecek bir tarih verirseniz içerik o zamana kadar yayınlanmaz. Boş bırakılırsa yayınlandığı an kullanılır.')
                    ->disabled(fn (): bool => ! $canPublish()),
            ]);
    }
}
