<?php

use App\Import\Legacy\ImportContext;
use App\Import\Legacy\Steps\FilesStep;
use App\Import\Legacy\Steps\PeopleStep;
use App\Models\Person;
use Database\Seeders\BoardsSeeder;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Fixtures\Legacy\LegacyDatabase;
use Tests\Fixtures\Legacy\LegacySite;

const ORPHAN_SECTION = 'Yetim dosyalar';

function runFiles(string $source, bool $dryRun = false, bool $withPeople = false): ImportContext
{
    $ctx = ImportContext::make($source, $dryRun);

    if ($withPeople) {
        (new PeopleStep)->run($ctx);
    }

    (new FilesStep)->run($ctx);

    return $ctx;
}

/** @return list<string> */
function orphanLines(ImportContext $ctx): array
{
    return $ctx->report->notes()[ORPHAN_SECTION] ?? [];
}

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    LegacyDatabase::fresh();
    $this->seed(BoardsSeeder::class);
});

it('copies the originals to the private disk and not to the public one', function () {
    $source = LegacySite::make(['uploads/_originals/x.jpeg', 'uploads/_originals/alt/z.png']);

    runFiles($source);

    expect(Storage::disk('local')->exists('legacy-originals/x.jpeg'))->toBeTrue()
        ->and(Storage::disk('local')->exists('legacy-originals/alt/z.png'))->toBeTrue()
        ->and(Storage::disk('public')->allFiles())->toBe([])
        ->and(Storage::disk('local')->get('legacy-originals/x.jpeg'))->toBe(file_get_contents($source.'/uploads/_originals/x.jpeg'));
});

it('does not rewrite a file that is already there', function () {
    $source = LegacySite::make(['uploads/_originals/x.jpeg']);
    Storage::disk('local')->put('legacy-originals/x.jpeg', 'edited');

    runFiles($source);

    expect(Storage::disk('local')->get('legacy-originals/x.jpeg'))->toBe('edited');
});

it('lists a file nothing points at as an orphan, but not the originals', function () {
    $source = LegacySite::make(['uploads/uyeler/y.webp', 'uploads/_originals/x.jpeg']);

    $ctx = runFiles($source);

    expect(orphanLines($ctx))->toBe(['uploads/uyeler/y.webp']);
});

it('does not list a file the database points at', function () {
    $source = LegacySite::make(['uploads/uyeler/y.webp', 'uploads/uyeler/z.webp']);
    $ctx = ImportContext::make($source);
    $ctx->referenceFile('uploads/uyeler/z.webp');
    (new FilesStep)->run($ctx);

    expect(orphanLines($ctx))->toBe(['uploads/uyeler/y.webp']);
});

it('does not call an already imported image an orphan on a re-run', function () {
    $source = LegacySite::make(['uploads/uyeler/foto.webp', 'uploads/uyeler/y.webp']);
    LegacyDatabase::person(['gorsel_yolu' => 'uploads/uyeler/foto.webp']);

    $first = runFiles($source, withPeople: true);

    expect(orphanLines($first))->toBe(['uploads/uyeler/y.webp'])
        ->and(Person::query()->count())->toBe(1);

    $second = runFiles($source, withPeople: true);

    expect($second->referencedFiles())->not->toContain('uploads/uyeler/foto.webp')
        ->and(orphanLines($second))->toBe(['uploads/uyeler/y.webp']);
});

it('finds a non-image orphan and ignores directories and symbolic links', function () {
    $source = LegacySite::make(['uploads/notlar/liste.txt']);
    mkdir($source.'/uploads/bos', 0777, true);
    symlink('/etc/hostname', $source.'/uploads/link.txt');

    $ctx = runFiles($source);

    expect(orphanLines($ctx))->toBe(['uploads/notlar/liste.txt']);
});

it('is fine with a source that has no uploads folder', function () {
    $source = LegacySite::make();

    $ctx = runFiles($source);

    expect(orphanLines($ctx))->toBe([])
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});

it('writes no file in a dry run but still counts and reports the same', function () {
    $source = LegacySite::make(['uploads/_originals/x.jpeg', 'uploads/uyeler/y.webp']);

    $writes = [];
    DB::listen(function ($query) use (&$writes): void {
        if (preg_match('/^\s*(insert|update|delete|replace)\b/i', $query->sql) === 1) {
            $writes[] = $query->sql;
        }
    });

    $dry = runFiles($source, true);

    expect(Storage::disk('local')->allFiles())->toBe([])
        ->and(Storage::disk('public')->allFiles())->toBe([])
        ->and($writes)->toBe([]);

    $real = runFiles($source);

    expect(Storage::disk('local')->exists('legacy-originals/x.jpeg'))->toBeTrue()
        ->and($dry->report->table('files')->counts())->toBe($real->report->table('files')->counts())
        ->and($dry->report->table('files')->counts()['imported'])->toBe(1)
        ->and(orphanLines($dry))->toBe(orphanLines($real));
});

it('does not list anything when uploads is a symbolic link out of the source', function () {
    $outside = LegacySite::make(['gizli/a.webp']);
    $source = LegacySite::make();
    symlink($outside.'/gizli', $source.'/uploads');

    $ctx = runFiles($source);

    expect(orphanLines($ctx))->toBe([]);
});

it('does not follow a symbolic link to a folder inside uploads', function () {
    $outside = LegacySite::make(['gizli/a.webp']);
    $source = LegacySite::make(['uploads/uyeler/y.webp']);
    symlink($outside.'/gizli', $source.'/uploads/dis');

    $ctx = runFiles($source);

    expect(orphanLines($ctx))->toBe(['uploads/uyeler/y.webp']);
});

it('reports a file the disk could not write as a failure, closes the stream and goes on', function () {
    $source = LegacySite::make(['uploads/_originals/a.jpeg', 'uploads/_originals/b.jpeg']);
    $streams = [];
    $written = [];

    $disk = Mockery::mock(Filesystem::class);
    $disk->shouldReceive('exists')->andReturn(false);
    $disk->shouldReceive('writeStream')->andReturnUsing(function (string $path, $stream) use (&$streams, &$written): bool {
        $streams[] = $stream;

        if (str_ends_with($path, 'a.jpeg')) {
            return false; // what a disk with 'throw' => false does on a failed write
        }

        $written[] = $path;

        return true;
    });
    Storage::shouldReceive('disk')->with('local')->andReturn($disk);

    $ctx = runFiles($source);
    $table = $ctx->report->table('files');

    expect($table->failedRows())->toBe(['uploads/_originals/a.jpeg' => 'kopyalanamadı'])
        ->and($table->wasImported('uploads/_originals/a.jpeg'))->toBeFalse()
        ->and($table->wasImported('uploads/_originals/b.jpeg'))->toBeTrue()
        ->and($written)->toBe(['legacy-originals/b.jpeg'])
        ->and($table->failedRows()['uploads/_originals/a.jpeg'])->not->toContain($source)
        ->and($streams)->toHaveCount(2);

    foreach ($streams as $stream) {
        expect(is_resource($stream))->toBeFalse();
    }
});

it('reports a failure when the disk throws, without the exception text', function () {
    $source = LegacySite::make(['uploads/_originals/a.jpeg']);

    $disk = Mockery::mock(Filesystem::class);
    $disk->shouldReceive('exists')->andReturn(false);
    $disk->shouldReceive('writeStream')->andThrow(new RuntimeException('Unable to write /srv/secret/path'));
    Storage::shouldReceive('disk')->with('local')->andReturn($disk);

    $ctx = runFiles($source);

    expect($ctx->report->table('files')->failedRows())->toBe(['uploads/_originals/a.jpeg' => 'kopyalanamadı']);
});
