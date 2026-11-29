<?php

namespace App\Import\Legacy;

use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * What every import step works with: the legacy connection (read only), the source folder,
 * the dry-run switch, the report and the ledger lookups.
 */
final class ImportContext
{
    /** Image extensions the importer accepts; SVG is left out on purpose (it can carry script). */
    private const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif'];

    private const ALT_LIMIT = 160;

    /** @var array<string, true> */
    private array $referenced = [];

    public function __construct(
        public readonly bool $dryRun,
        public readonly ImportReport $report,
        private readonly string $sourceRoot,
    ) {}

    public static function make(string $sourceRoot, bool $dryRun = false): self
    {
        return new self($dryRun, new ImportReport($dryRun), $sourceRoot);
    }

    /**
     * Only SELECT may run on this connection (the database user holds nothing else).
     */
    public function legacy(): Connection
    {
        return DB::connection('legacy');
    }

    /**
     * The resolved --source folder (read-only), for steps that must list source directories; "" when it does not exist.
     */
    public function sourceRoot(): string
    {
        $root = realpath($this->sourceRoot);

        return $root === false ? '' : $root;
    }

    /**
     * Real path of a regular file below --source, or null: outside the root, absolute, containing "..",
     * reached through a symbolic link, not a regular file or missing.
     */
    public function sourcePath(string $relative): ?string
    {
        return $this->locate($relative);
    }

    /**
     * Runs $fn in a transaction on the default connection. A dry run does not call it and returns null.
     *
     * @param  Closure(): mixed  $fn
     */
    public function write(Closure $fn): mixed
    {
        if ($this->dryRun) {
            return null;
        }

        return DB::transaction($fn);
    }

    /**
     * Applies the image rule to a legacy image path, the same way in a dry run and a real run, and writes nothing.
     * Findings go to the report's missing images, with the reason:
     * empty ("görsel yok"), placehold.co ("yer tutucu görsel vardı"), any other URL ("uzak görsel, indirilmedi"),
     * and a file that is missing, outside the source root, behind a symbolic link or not an image ("eksik dosya").
     * A found file is remembered through referenceFile().
     *
     * Call it OUTSIDE write(), only for the rows that will be created (new rows, not ones the ledger
     * already holds), in both modes. Then a dry run reports exactly what a real run reports.
     * Returns the real absolute path to hand to attachChecked(), or null when there is nothing to attach.
     */
    public function checkImage(string $owner, ?string $legacyPath): ?string
    {
        $path = trim((string) $legacyPath);

        if ($path === '') {
            $this->report->missingImage($owner, '', 'görsel yok');

            return null;
        }

        // A URL scheme (two or more letters, so a drive letter is not one) or a protocol-relative address.
        if (preg_match('#^(?:[a-z][a-z0-9+.\-]+:|//)#i', $path) === 1) {
            $host = strtolower((string) parse_url(str_starts_with($path, '//') ? 'https:'.$path : $path, PHP_URL_HOST));
            $placeholder = $host === 'placehold.co' || str_ends_with($host, '.placehold.co');

            $this->report->missingImage($owner, $path, $placeholder ? 'yer tutucu görsel vardı' : 'uzak görsel, indirilmedi');

            return null;
        }

        $real = $this->sourcePath($path);

        if ($real === null || ! in_array(strtolower(pathinfo($real, PATHINFO_EXTENSION)), self::IMAGE_EXTENSIONS, true)) {
            $this->report->missingImage($owner, $path, 'eksik dosya');

            return null;
        }

        $this->referenceFile($path);

        return $real;
    }

    /**
     * Copies a file that checkImage() approved into a media collection (the source file is kept) and writes
     * the old relative path to the "legacy_path" custom property, the alt text (cut at 160 characters) to "alt".
     *
     * Call it INSIDE write(), after the model is saved. A dry run never reaches it because write() does not
     * run its closure. It reports nothing: checkImage() already did.
     */
    public function attachChecked(HasMedia&Model $model, string $collection, string $realPath, string $legacyPath, string $alt): Media
    {
        return $model->addMedia($realPath)
            ->preservingOriginal()
            ->withCustomProperties([
                'legacy_path' => $this->normalize($legacyPath),
                'alt' => mb_substr($alt, 0, self::ALT_LIMIT),
            ])
            ->toMediaCollection($collection);
    }

    /**
     * Remembers a source file the database points at, so the files step can list the rest as orphans.
     */
    public function referenceFile(string $relative): void
    {
        $this->referenced[$this->normalize($relative)] = true;
    }

    /**
     * @return list<string> sorted
     */
    public function referencedFiles(): array
    {
        $files = array_map(strval(...), array_keys($this->referenced));
        sort($files);

        return $files;
    }

    /**
     * The new record an old row became: the model from the ledger; true when the row was counted as
     * imported in this run but a dry run did not write it; null when there is none (never imported,
     * failed or deleted permanently). Dependent steps use it so dry-run counts match a real run.
     *
     * @param  class-string<Model>  $targetClass
     */
    public function resolve(string $table, string $key, string $targetClass): Model|true|null
    {
        $lookup = LegacyMap::lookup($table, $key, $targetClass);

        if ($lookup->exists()) {
            return $lookup->target;
        }

        if ($lookup->isNew() && $this->report->wasImported($table, $key)) {
            return true;
        }

        return null;
    }

    private function locate(string $relative): ?string
    {
        $root = realpath($this->sourceRoot);

        if ($root === false || ! is_dir($root)) {
            return null;
        }

        // Absolute, drive-letter, empty and NUL-containing paths never get near the file system.
        if ($relative === '' || str_contains($relative, "\0") || str_starts_with($relative, '/') || str_starts_with($relative, '\\') || preg_match('#^[a-z]:#i', $relative) === 1) {
            return null;
        }

        $segments = preg_split('#[/\\\\]+#', $relative) ?: [];

        if (in_array('..', $segments, true)) {
            return null;
        }

        $current = $root;

        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }

            $current .= '/'.$segment;

            if (is_link($current)) {
                return null;
            }
        }

        if (! is_file($current)) {
            return null;
        }

        $real = realpath($current);

        if ($real === false || ! str_starts_with($real, $root.'/')) {
            return null;
        }

        return $real;
    }

    private function normalize(string $relative): string
    {
        $parts = array_filter(preg_split('#[/\\\\]+#', trim($relative)) ?: [], fn (string $part): bool => $part !== '' && $part !== '.');

        return implode('/', $parts);
    }
}
