<?php

namespace App\Import\Legacy\Steps;

use App\Import\Legacy\ImportContext;
use App\Import\Legacy\TableReport;
use FilesystemIterator;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use SplFileInfo;
use Throwable;

/**
 * uploads/_originals/** -> private disk (legacy-originals/), and the list of orphan files in uploads/.
 * Report table: 'files' (source = original files found, imported = copied or, in a dry run, to be copied,
 * already_imported = copy already there).
 */
class FilesStep implements Step
{
    private const TABLE = 'files';

    private const UPLOADS = 'uploads';

    private const ORIGINALS = 'uploads/_originals';

    private const TARGET = 'legacy-originals';

    private const NOTES_ORPHANS = 'Yetim dosyalar';

    public function name(): string
    {
        return 'Dosyalar';
    }

    public function run(ImportContext $ctx): void
    {
        $table = $ctx->report->table(self::TABLE);
        $disk = Storage::disk('local');

        $files = $this->filesUnder($ctx, self::UPLOADS);
        $referenced = array_fill_keys($ctx->referencedFiles(), true);

        // Rows the ledger already holds never call referenceFile(): their images are known by the media records.
        foreach ($this->importedLegacyPaths() as $path) {
            $referenced[$path] = true;
        }

        foreach ($files as $relative => $real) {
            if (str_starts_with($relative, self::ORIGINALS.'/')) {
                $this->copyOriginal($ctx, $table, $disk, $relative, $real);

                continue;
            }

            if (! isset($referenced[$relative])) {
                $ctx->report->note(self::NOTES_ORPHANS, $relative);
            }
        }
    }

    private function copyOriginal(ImportContext $ctx, TableReport $table, Filesystem $disk, string $relative, string $real): void
    {
        $table->source(1);
        $target = self::TARGET.'/'.substr($relative, strlen(self::ORIGINALS.'/'));

        if ($disk->exists($target)) {
            $table->alreadyImported($relative, false);

            return;
        }

        if (! $ctx->dryRun && ! $this->copy($disk, $real, $target)) {
            // Fixed text on purpose: exception messages carry absolute host paths.
            $table->failed($relative, 'kopyalanamadı');

            return;
        }

        $table->imported($relative);
    }

    /**
     * Streams one file to the disk. False when it cannot be read or written; the disks do not throw on a failed
     * write ('throw' => false), they return false, so the result is checked as well as exceptions.
     */
    private function copy(Filesystem $disk, string $real, string $target): bool
    {
        $stream = @fopen($real, 'rb');

        if ($stream === false) {
            return false;
        }

        try {
            return $disk->writeStream($target, $stream) !== false;
        } catch (Throwable) {
            return false;
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }

    /**
     * Regular files below a source folder as relative path => real path, sorted. Symbolic links and anything
     * ImportContext::sourcePath() refuses are left out.
     *
     * @return array<string, string>
     */
    private function filesUnder(ImportContext $ctx, string $folder): array
    {
        $root = $ctx->sourceRoot();
        $base = $root === '' ? false : realpath($root.'/'.$folder);

        // The folder itself may not be a link or lead out of the root; every file is checked again by sourcePath().
        if ($base === false || ! is_dir($base) || is_link($root.'/'.$folder) || ! str_starts_with($base, $root.'/')) {
            return [];
        }

        $found = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if ($file->isLink() || ! $file->isFile()) {
                continue;
            }

            $relative = $folder.'/'.ltrim(substr($file->getPathname(), strlen($base)), '/');
            $real = $ctx->sourcePath($relative);

            if ($real !== null) {
                $found[$relative] = $real;
            }
        }

        ksort($found);

        return $found;
    }

    /**
     * @return list<string>
     */
    private function importedLegacyPaths(): array
    {
        $paths = [];

        foreach (Media::query()->select(['id', 'custom_properties'])->lazy() as $media) {
            $path = $media->getCustomProperty('legacy_path');

            if (is_string($path) && $path !== '') {
                $paths[] = $path;
            }
        }

        return $paths;
    }
}
