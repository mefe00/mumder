<?php

/**
 * SPEC §5 bans, enforced on every source file of the front end: no forbidden blue, emoji, extra font,
 * scroll reveal or loader, and only the CSP build of Alpine.
 *
 * @return list<string> "path:line" of every line that matches the pattern
 */
function scanFor(string $pattern): array
{
    $hits = [];

    foreach (['views', 'css', 'js'] as $directory) {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path($directory), FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            if (! $file->isFile()) {
                continue;
            }

            foreach (file($file->getPathname()) as $number => $line) {
                if (preg_match($pattern, $line) === 1) {
                    $hits[] = str_replace(resource_path().'/', '', $file->getPathname()).':'.($number + 1);
                }
            }
        }
    }

    return $hits;
}

it('never uses the banned blue', fn () => expect(scanFor('/#1565c0|rgb\(\s*21\s*,\s*101\s*,\s*192\s*\)/i'))->toBe([]));

it('contains no emoji', fn () => expect(scanFor('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE0F}]/u'))->toBe([]));

it('uses only the two font families', fn () => expect(scanFor('/Poppins|Playfair|Segoe UI|Outfit|Orbitron|Caveat|Georgia|Instrument Sans|fonts\.bunny|fonts\.googleapis/i'))->toBe([]));

it('has no scroll reveal, loader or intro video', fn () => expect(scanFor('/IntersectionObserver|data-aos|@keyframes|(?<![\w-])animate-|preloader|particles|<video[^>]*autoplay/i'))->toBe([]));

it('uses only the CSP build of Alpine', fn () => expect(scanFor("/from\\s+'alpinejs'/"))->toBe([]));

it('uses status colours only in form components', function () {
    // The showcase is allowed too: its colour swatches have to show the two status colours.
    $allowed = fn (string $path): bool => str_starts_with($path, 'views/components/form/')
        || in_array($path, ['views/components/alert.blade.php', 'views/onizleme/bilesenler.blade.php'], true);

    // A danger or success utility class: text-danger, border-success, ring-danger/40, focus:border-danger ...
    $hits = array_filter(
        scanFor('/(?<![\w-])(?:[a-z-]+:)*(?:bg|text|border|ring|outline|fill|stroke|accent|decoration|divide|from|via|to|caret|shadow)-(?:danger|success)(?![\w-])/'),
        fn (string $hit): bool => ! $allowed(explode(':', $hit)[0]),
    );

    expect(array_values($hits))->toBe([]);
});

it('has no inline style attributes in views', fn () => expect(scanFor('/\sstyle\s*=/i'))->toBe([]));
