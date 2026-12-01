<?php

namespace App\Console\Commands;

use App\Support\MediaDimensions as Dimensions;
use Illuminate\Console\Command;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Measures the images that were added before dimensions were recorded (e.g. by the legacy import).
 * Safe to run again: media that already has a size is skipped unless --force is given.
 */
class MediaDimensions extends Command
{
    protected $signature = 'mumder:media-dimensions {--force : Boyutu kayıtlı olanları da yeniden ölçer}';

    protected $description = 'Görsel medyaların genişlik ve yüksekliğini ölçüp kaydeder';

    public function handle(): int
    {
        $force = (bool) $this->option('force');
        $measured = 0;
        $failed = 0;
        $skipped = 0;

        Media::query()
            ->where('mime_type', 'like', 'image/%')
            ->chunkById(200, function ($items) use ($force, &$measured, &$failed, &$skipped): void {
                foreach ($items as $media) {
                    if (! $force && Dimensions::stored($media) !== null) {
                        $skipped++;

                        continue;
                    }

                    Dimensions::measureAndStore($media) ? $measured++ : $failed++;
                }
            });

        $this->info("{$measured} görsel ölçüldü, {$failed} görsel ölçülemedi, {$skipped} görsel zaten kayıtlıydı.");

        return self::SUCCESS;
    }
}
