<?php

namespace App\Listeners;

use App\Support\MediaDimensions;
use Illuminate\Support\Facades\Log;
use Spatie\MediaLibrary\MediaCollections\Events\MediaHasBeenAddedEvent;
use Throwable;

/**
 * Writes the pixel size of every newly added image into the media's custom properties.
 * Runs synchronously (the original file exists when the event fires); a failure is logged and never breaks the upload.
 * Registered by Laravel's event discovery through the typed handle() argument.
 */
class StoreMediaDimensions
{
    public function handle(MediaHasBeenAddedEvent $event): void
    {
        try {
            MediaDimensions::measureAndStore($event->media);
        } catch (Throwable $e) {
            Log::warning('Image dimensions could not be stored.', ['media_id' => $event->media->getKey(), 'error' => $e->getMessage()]);
        }
    }
}
