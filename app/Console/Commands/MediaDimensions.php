<?php

namespace App\Console\Commands;

use App\Models\GalleryItem;
use App\Support\MediaDimensions as Dimensions;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Measures the images that were added before dimensions were recorded (e.g. by the legacy import) and flags the
 * truncated ones (cut-off uploads with a flat grey lower part).
 * Safe to run again: media that already has a size and a truncation flag is skipped unless --force is given;
 * a missing flag alone is filled in without measuring the size again, and a file that could not be read is
 * marked and only tried again with --force.
 */
class MediaDimensions extends Command
{
    protected $signature = 'mumder:media-dimensions {--force : Boyutu ve bozukluk bayrağı kayıtlı olanları da yeniden ölçer}';

    protected $description = 'Görsel medyaların genişlik ve yüksekliğini ölçüp kaydeder, yarım kalmış (alt kısmı gri) görselleri işaretler';

    public function handle(): int
    {
        $force = (bool) $this->option('force');
        $measured = 0;
        $failed = 0;
        $skipped = 0;
        $flagged = 0;
        /** @var list<string> $truncated */
        $truncated = [];

        Media::query()
            ->where('mime_type', 'like', 'image/%')
            ->chunkById(200, function ($items) use ($force, &$measured, &$failed, &$skipped, &$flagged, &$truncated): void {
                foreach ($items as $media) {
                    $hasSize = Dimensions::stored($media) !== null;

                    if ($force) {
                        Dimensions::measureAndStore($media) ? $measured++ : $failed++;
                    } elseif (! $hasSize && Dimensions::failed($media)) {
                        // Marked as unreadable earlier: only --force tries it again.
                        $failed++;
                    } elseif (! $hasSize) {
                        Dimensions::measureAndStore($media) ? $measured++ : $failed++;
                    } elseif (Dimensions::storedTruncated($media) === null) {
                        Dimensions::storeTruncated($media) ? $flagged++ : $failed++;
                    } else {
                        $skipped++;
                    }

                    if (Dimensions::storedTruncated($media) === true) {
                        $truncated[] = $this->describe($media);
                    }
                }
            });

        $this->info("{$measured} görsel ölçüldü, {$failed} görsel ölçülemedi, {$skipped} görsel zaten kayıtlıydı.");

        if ($flagged > 0) {
            $this->info("{$flagged} görselin bozukluk bayrağı tamamlandı.");
        }

        $this->info(count($truncated).' bozuk (yarım kalmış) görsel bulundu.');

        foreach ($truncated as $line) {
            $this->line('  - '.$line);
        }

        return self::SUCCESS;
    }

    /**
     * "Gallery: Title (collection, media #id)" for the editor who has to replace the file.
     */
    private function describe(Media $media): string
    {
        $owner = $media->model;
        $type = $owner instanceof Model ? class_basename($owner) : class_basename((string) $media->model_type);

        return sprintf('%s: %s (%s, medya #%d)', $type, $this->title($owner), $media->collection_name, $media->id);
    }

    private function title(?Model $owner): string
    {
        if (! $owner instanceof Model) {
            return '(silinmiş kayıt)';
        }

        if ($owner instanceof GalleryItem) {
            $gallery = $owner->gallery;

            return ($gallery !== null ? $gallery->title.' / ' : '').'öğe #'.$owner->getKey();
        }

        foreach (['title', 'name'] as $attribute) {
            $value = $owner->getAttribute($attribute);

            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return '#'.$owner->getKey();
    }
}
