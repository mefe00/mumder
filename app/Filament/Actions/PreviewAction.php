<?php

namespace App\Filament\Actions;

use App\Models\Contracts\Previewable;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

class PreviewAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'preview';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Sitede önizle')
            ->icon(Heroicon::OutlinedEye)
            ->color('gray')
            ->visible(fn (?Model $record): bool => $record instanceof Previewable && $record->exists)
            ->url(fn (Model $record): string => $record instanceof Previewable ? $record->previewUrl() : '#', shouldOpenInNewTab: true);
    }
}
