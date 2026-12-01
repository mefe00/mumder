<?php

namespace App\Support;

use GdImage;
use Illuminate\Support\Facades\DB;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

/**
 * Pixel size of an image media item, kept in its `custom_properties` (`width`, `height`) so the front end can tell
 * a poster (portrait or square, text baked into the image) from a photo without opening the file on every request.
 *
 * It also records `truncated`: legacy files whose upload was cut short decode with a flat mid-grey (#808080) lower part.
 */
class MediaDimensions
{
    /** Width of the copy the truncation check runs on. */
    private const CHECK_WIDTH = 200;

    /** Share of the height a flat grey bottom band may take before the image counts as truncated. */
    private const TRUNCATED_MIN_SHARE = 0.03;

    private const GREY_MIN = 120;

    private const GREY_MAX = 136;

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
        foreach (self::paths($media) as $path) {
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
     * Stored truncation flag; null when it was never checked.
     */
    public static function storedTruncated(Media $media): ?bool
    {
        $value = $media->getCustomProperty('truncated');

        return is_bool($value) ? $value : null;
    }

    /**
     * Whether the file ends in a flat grey band (a cut-off upload): going up from the bottom edge, rows whose sample
     * points are all one and the same grey (R=G=B between 120 and 136) are counted, and more than 3% of the height
     * means truncated. The check runs on a copy at most 200 px wide. Null when the image cannot be decoded.
     */
    public static function detectTruncated(string $path): ?bool
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        $info = @getimagesize($path);

        if (! is_array($info) || $info[0] < 1 || $info[1] < 1 || ! self::fitsInMemory($info[0] * $info[1])) {
            return null;
        }

        $contents = @file_get_contents($path);
        $image = $contents === false ? false : @imagecreatefromstring($contents);
        unset($contents);

        if ($image === false) {
            return null;
        }

        try {
            if (imagesx($image) > self::CHECK_WIDTH) {
                $scaled = imagescale($image, self::CHECK_WIDTH, -1, IMG_BILINEAR_FIXED);

                if ($scaled === false) {
                    return null;
                }

                imagedestroy($image);
                $image = $scaled;
            }

            $width = imagesx($image);
            $height = imagesy($image);
            $columns = array_values(array_unique(array_map(
                fn (int $i): int => min($width - 1, intdiv($width * $i, 8)),
                range(1, 7),
            )));
            $flat = 0;

            for ($y = $height - 1; $y >= 0; $y--) {
                if (! self::rowIsFlatGrey($image, $y, $columns)) {
                    break;
                }

                $flat++;
            }

            return $flat > $height * self::TRUNCATED_MIN_SHARE;
        } finally {
            imagedestroy($image);
        }
    }

    /**
     * True when an earlier attempt could not read the file: it is not tried again while serving requests
     * (only `mumder:media-dimensions --force` retries it).
     */
    public static function failed(Media $media): bool
    {
        return $media->getCustomProperty('dimensions_failed') === true;
    }

    /**
     * Measures the file and saves its size and truncation flag on the media; false when it could not be measured.
     * An unreadable file is marked (`dimensions_failed`) so that it is not measured again on every request.
     */
    public static function measureAndStore(Media $media): bool
    {
        try {
            $size = self::measure($media);
        } catch (Throwable) {
            $size = null;
        }

        if ($size === null) {
            self::updateProperties($media, ['dimensions_failed' => true]);

            return false;
        }

        self::updateProperties($media, [
            'width' => $size[0],
            'height' => $size[1],
            'truncated' => self::measureTruncated($media),
        ], ['dimensions_failed']);

        return true;
    }

    /**
     * Checks the file for a cut-off upload and saves the flag only; false when the media has no readable file.
     * An image that cannot be decoded counts as not truncated: it cannot be judged, so it is not flagged.
     */
    public static function storeTruncated(Media $media): bool
    {
        if (self::readablePath($media) === null) {
            return false;
        }

        self::updateProperties($media, ['truncated' => self::measureTruncated($media)]);

        return true;
    }

    /**
     * Writes only the custom_properties column, merged into the value in the database (not the possibly stale copy
     * held by the model), so a concurrent edit of another key (e.g. the alt text) or of another column is not lost.
     *
     * @param  array<string, mixed>  $set
     * @param  list<string>  $forget
     */
    private static function updateProperties(Media $media, array $set, array $forget = []): void
    {
        if (! $media->exists) {
            return;
        }

        $merged = DB::transaction(function () use ($media, $set, $forget): array {
            $current = $media->newQuery()->whereKey($media->getKey())->lockForUpdate()->first(['id', 'custom_properties']);
            $properties = $current !== null ? ($current->custom_properties ?? []) : ($media->custom_properties ?? []);

            foreach ($forget as $key) {
                unset($properties[$key]);
            }

            $properties = array_merge($properties, $set);

            $media->newQuery()->whereKey($media->getKey())->toBase()->update([
                'custom_properties' => json_encode($properties, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);

            return $properties;
        });

        $media->custom_properties = $merged;
        $media->syncOriginalAttribute('custom_properties');
    }

    private static function measureTruncated(Media $media): bool
    {
        try {
            foreach (self::paths($media) as $path) {
                if (! is_file($path)) {
                    continue;
                }

                $truncated = self::detectTruncated($path);

                if ($truncated !== null) {
                    return $truncated;
                }
            }
        } catch (Throwable) {
            // Not judgeable: not flagged.
        }

        return false;
    }

    private static function readablePath(Media $media): ?string
    {
        foreach (self::paths($media) as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private static function paths(Media $media): array
    {
        $paths = [$media->getPath()];

        foreach (array_keys($media->generated_conversions ?? []) as $conversion) {
            $paths[] = $media->getPath((string) $conversion);
        }

        return $paths;
    }

    /**
     * @param  list<int>  $columns
     */
    private static function rowIsFlatGrey(GdImage $image, int $y, array $columns): bool
    {
        $first = null;

        foreach ($columns as $x) {
            $rgb = imagecolorat($image, $x, $y) & 0xFFFFFF;

            if ($first === null) {
                $first = $rgb;
            } elseif ($rgb !== $first) {
                return false;
            }
        }

        $red = ($first >> 16) & 0xFF;

        return $red >= self::GREY_MIN
            && $red <= self::GREY_MAX
            && $red === (($first >> 8) & 0xFF)
            && $red === ($first & 0xFF);
    }

    /**
     * A decoded truecolor image takes about 4 bytes per pixel; skip files that would not fit in the memory left.
     */
    private static function fitsInMemory(int $pixels): bool
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));

        return $limit <= 0 || $pixels * 5 < $limit - memory_get_usage();
    }
}
