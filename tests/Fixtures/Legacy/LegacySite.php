<?php

namespace Tests\Fixtures\Legacy;

use RuntimeException;

/**
 * Builds a throw-away copy of the old site's file tree (uploads/, image/ ...) for import tests.
 */
final class LegacySite
{
    private static ?string $path = null;

    /** @var list<string> */
    private static array $roots = [];

    private static bool $cleanupRegistered = false;

    /**
     * Creates a fresh source root and returns it. A list entry ("image/a/b.webp") gets generated
     * content: a 2x2 pixel image for image extensions (webp, png, jpg), a short text otherwise.
     * A "path => content" entry writes exactly that content.
     *
     * @param  array<int|string, string>  $files
     */
    public static function make(array $files = []): string
    {
        $root = sys_get_temp_dir().'/mumder-legacy-site-'.bin2hex(random_bytes(6));

        if (! mkdir($root, 0777, true) && ! is_dir($root)) {
            throw new RuntimeException("Cannot create {$root}");
        }

        self::$roots[] = $root;
        self::$path = $root;

        if (! self::$cleanupRegistered) {
            self::$cleanupRegistered = true;
            register_shutdown_function([self::class, 'cleanup']);
        }

        foreach ($files as $key => $value) {
            $relative = is_int($key) ? $value : $key;
            $content = is_int($key) ? self::contentFor($relative) : $value;
            $target = $root.'/'.$relative;

            if (! is_dir(dirname($target))) {
                mkdir(dirname($target), 0777, true);
            }

            file_put_contents($target, $content);
        }

        return $root;
    }

    /**
     * The root made last.
     */
    public static function path(): string
    {
        return self::$path ?? throw new RuntimeException('LegacySite::make() has not been called.');
    }

    public static function cleanup(): void
    {
        foreach (self::$roots as $root) {
            self::remove($root);
        }

        self::$roots = [];
        self::$path = null;
    }

    private static function contentFor(string $relative): string
    {
        $extension = strtolower(pathinfo($relative, PATHINFO_EXTENSION));

        if (! in_array($extension, ['webp', 'png', 'jpg', 'jpeg'], true)) {
            return 'dummy';
        }

        $image = imagecreatetruecolor(2, 2);

        ob_start();

        match ($extension) {
            'webp' => imagewebp($image, null),
            'png' => imagepng($image),
            default => imagejpeg($image),
        };

        return (string) ob_get_clean();
    }

    private static function remove(string $path): void
    {
        if (is_link($path) || is_file($path)) {
            @unlink($path);

            return;
        }

        if (! is_dir($path)) {
            return;
        }

        foreach (scandir($path) ?: [] as $entry) {
            if ($entry !== '.' && $entry !== '..') {
                self::remove($path.'/'.$entry);
            }
        }

        @rmdir($path);
    }
}
