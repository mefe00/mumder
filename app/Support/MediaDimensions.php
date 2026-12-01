<?php

namespace App\Support;

use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

/**
 * Pixel size of an image media item, kept in its `custom_properties` (`width`, `height`) so the front end can tell
 * a poster (portrait or square, text baked into the image) from a photo without opening the file on every request.
 */
class MediaDimensions
{
    /**
     * Stored size as [width, height]; null when it is missing or not a positive pair.
     *
     * @return array{int, int}|null
     */
    public static function stored(Media $media): ?array
    {
        $width = $media->getCustomProperty('width');
        $height = $media->getCustomProperty('height');

        if (! is_numeric($width) || ! is_numeric($height) || (int) $width < 1 || (int) $height < 1) {
            return null;
        }

        return [(int) $width, (int) $height];
    }

    /**
     * Measures the original file (else the first generated conversion), without saving anything.
     *
     * @return array{int, int}|null
     */
    public static function measure(Media $media): ?array
    {
        $paths = [$media->getPath()];

        foreach (array_keys($media->generated_conversions ?? []) as $conversion) {
            $paths[] = $media->getPath((string) $conversion);
        }

        foreach ($paths as $path) {
            if (! is_file($path)) {
                continue;
            }

            $size = @getimagesize($path);

            if (is_array($size) && $size[0] > 0 && $size[1] > 0) {
                return [(int) $size[0], (int) $size[1]];
            }
        }

        return null;
    }

    /**
     * Measures the file and saves the size on the media; false when it could not be measured.
     */
    public static function measureAndStore(Media $media): bool
    {
        try {
            $size = self::measure($media);
        } catch (Throwable) {
            return false;
        }

        if ($size === null) {
            return false;
        }

        $media->setCustomProperty('width', $size[0]);
        $media->setCustomProperty('height', $size[1]);
        $media->save();

        return true;
    }
}
