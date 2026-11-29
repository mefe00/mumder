<?php

use App\Import\Legacy\ImportContext;
use App\Import\Legacy\ImportPipeline;
use App\Import\Legacy\LegacyMap;
use App\Import\Legacy\LegacySchema;
use App\Import\Legacy\Steps\ContentStep;
use App\Import\Legacy\Steps\FilesStep;
use App\Import\Legacy\Steps\PeopleStep;
use App\Import\Legacy\Steps\RedirectsStep;
use App\Import\Legacy\Steps\RolesStep;
use App\Import\Legacy\Steps\StaticHtmlStep;
use App\Import\Legacy\Steps\Step;
use App\Models\Person;
use Database\Seeders\BoardsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\Fixtures\Legacy\LegacyDatabase;
use Tests\Fixtures\Legacy\LegacySite;

/**
 * Ad hoc step following the contract for steps with images: the image rule runs outside write(), for the
 * rows that will be created, in both modes; only the copy happens inside write(). Each fixture row is
 * [source key, person name, legacy image path].
 *
 * @param  list<array{0: string, 1: string, 2: ?string}>  $rows
 */
function demoStep(array $rows = [['1', 'Deneme Kişi', 'image/a.webp']]): Step
{
    return new class($rows) implements Step
    {
        /** @param  list<array{0: string, 1: string, 2: ?string}>  $rows */
        public function __construct(private array $rows) {}

        public function name(): string
        {
            return 'Deneme adımı';
        }

        public function run(ImportContext $ctx): void
        {
            $table = $ctx->report->table('uyeler');
            $table->source(count($this->rows) + 1);

            foreach ($this->rows as [$key, $name, $legacyPath]) {
                $lookup = LegacyMap::lookup('uyeler', $key, Person::class);

                if (! $lookup->isNew()) {
                    $table->alreadyImported($key, sourceChanged: false);

                    continue;
                }

                $real = $ctx->checkImage($name, $legacyPath);

                $ctx->write(function () use ($ctx, $name, $key, $real, $legacyPath): void {
                    $person = Person::create(['name' => $name]);

                    if ($real !== null) {
                        $ctx->attachChecked($person, 'photo', $real, (string) $legacyPath, $name);
                    }

                    LegacyMap::record('uyeler', $key, $person, 'h');
                });

                $table->imported($key);
            }

            $table->alreadyImported('99', sourceChanged: true);

            // Reads from the legacy connection are fine.
            DB::connection('legacy')->table('uyeler')->count();
        }
    };
}

/**
 * @param  list<array{0: string, 1: string, 2: ?string}>  $rows
 */
function bindDemoPipeline(array $rows): void
{
    app()->instance(ImportPipeline::class, new class(demoStep($rows)) extends ImportPipeline
    {
        public function __construct(private Step $step) {}

        public function steps(): array
        {
            return [$this->step];
        }
    });
}

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    LegacyDatabase::fresh();
    $this->seed(BoardsSeeder::class);
    Activity::query()->delete(); // the seeder logged the boards; only what the import writes counts
    $this->source = LegacySite::make(['image/a.webp']);
    bindDemoPipeline([['1', 'Deneme Kişi', 'image/a.webp']]);
});

it('runs the steps in the agreed order', function () {
    $this->app->forgetInstance(ImportPipeline::class);

    expect(array_map(fn (Step $step): string => $step::class, (new ImportPipeline)->steps()))->toBe([
        PeopleStep::class,
        RolesStep::class,
        ContentStep::class,
        StaticHtmlStep::class,
        RedirectsStep::class,
        FilesStep::class,
    ]);
});

it('writes nothing to any database or disk in a dry run', function () {
    $defaultWrites = [];
    $legacyWrites = [];

    DB::listen(function ($query) use (&$defaultWrites, &$legacyWrites): void {
        if (preg_match('/^\s*(insert|update|delete|replace|create|alter|drop)\b/i', $query->sql) !== 1) {
            return;
        }

        if ($query->connectionName === 'legacy') {
            $legacyWrites[] = $query->sql;
        } else {
            $defaultWrites[] = $query->sql;
        }
    });

    $this->artisan('mumder:import', ['--dry-run' => true, '--source' => $this->source])
        ->expectsOutputToContain('Aktarılacak')
        ->assertExitCode(0);

    expect($defaultWrites)->toBe([])
        ->and($legacyWrites)->toBe([])
        ->and(Person::query()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBe([])
        ->and(Activity::query()->count())->toBe(0);
});

it('names the dry-run report file with a -dry-run suffix and counts what would be imported', function () {
    $this->artisan('mumder:import', ['--dry-run' => true, '--source' => $this->source])->assertExitCode(0);

    $files = Storage::disk('local')->allFiles('import-reports');

    expect($files)->toHaveCount(1)
        ->and($files[0])->toMatch('#^import-reports/\d{8}-\d{6}-dry-run\.md$#');

    $markdown = Storage::disk('local')->get($files[0]);

    expect($markdown)->toContain('Kuru çalıştırma')
        ->and($markdown)->toContain('Aktarılacak')
        ->and($markdown)->toContain('uyeler');
});

it('imports for real, logs a single summary and reports the counts', function () {
    $this->artisan('mumder:import', ['--source' => $this->source])
        ->doesntExpectOutputToContain('Aktarılacak')
        ->expectsOutputToContain('Aktarılan')
        ->assertExitCode(0);

    $person = Person::query()->firstOrFail();

    expect($person->getFirstMedia('photo'))->not->toBeNull()
        ->and(Storage::disk('public')->allFiles())->not->toBe([]);

    // No row-by-row log; one summary entry at the end.
    expect(Activity::query()->count())->toBe(1);

    $summary = Activity::query()->firstOrFail();

    expect($summary->description)->toBe('Eski siteden içerik aktarıldı')
        ->and($summary->properties->toArray())->toMatchArray(['uyeler' => ['source' => 2, 'imported' => 1, 'already_imported' => 1, 'skipped' => 0, 'failed' => 0]]);

    $files = Storage::disk('local')->allFiles('import-reports');

    expect($files)->toHaveCount(1)
        ->and($files[0])->not->toContain('dry-run');
});

it('turns logging back on after the run', function () {
    $this->artisan('mumder:import', ['--source' => $this->source])->assertExitCode(0);

    Person::create(['name' => 'Sonradan Eklenen']);

    expect(Activity::query()->where('description', 'created')->count())->toBe(1);
});

it('exits with 1 and lists the error when a row fails', function () {
    $this->app->instance(ImportPipeline::class, new class extends ImportPipeline
    {
        public function steps(): array
        {
            return [new class implements Step
            {
                public function name(): string
                {
                    return 'Hatalı adım';
                }

                public function run(ImportContext $ctx): void
                {
                    $ctx->report->table('uyeler')->failed('7', 'Deneme hatası');
                }
            }];
        }
    });

    $this->artisan('mumder:import', ['--source' => $this->source])->assertExitCode(1);

    expect(Storage::disk('local')->get(Storage::disk('local')->allFiles('import-reports')[0]))->toContain('Deneme hatası');
});

it('writes a report and exits with 1 when a step throws', function () {
    $this->app->instance(ImportPipeline::class, new class extends ImportPipeline
    {
        public function steps(): array
        {
            return [new class implements Step
            {
                public function name(): string
                {
                    return 'Çöken adım';
                }

                public function run(ImportContext $ctx): void
                {
                    throw new RuntimeException('beklenmeyen');
                }
            }];
        }
    });

    $this->artisan('mumder:import', ['--source' => $this->source])
        ->expectsOutputToContain('Çöken adım')
        ->assertExitCode(1);

    expect(Storage::disk('local')->allFiles('import-reports'))->toHaveCount(1);
});

it('resolves a person counted in a dry run so that dependent steps see the same numbers', function () {
    $ctx = ImportContext::make($this->source, dryRun: true);

    expect($ctx->resolve('uyeler', '5', Person::class))->toBeNull();

    $ctx->report->table('uyeler')->imported('5');

    expect($ctx->resolve('uyeler', '5', Person::class))->toBeTrue();
});

it('resolves to the model once the ledger holds it', function () {
    $ctx = ImportContext::make($this->source);
    $person = Person::factory()->create();

    expect($ctx->resolve('uyeler', '5', Person::class))->toBeNull();

    LegacyMap::record('uyeler', '5', $person, 'h');

    expect($ctx->resolve('uyeler', '5', Person::class)?->is($person))->toBeTrue();

    $person->forceDelete();

    expect($ctx->resolve('uyeler', '5', Person::class))->toBeNull();
});

it('does not run the write closure in a dry run and runs it in a transaction otherwise', function () {
    $dry = ImportContext::make($this->source, dryRun: true);
    $real = ImportContext::make($this->source);
    $ran = 0;

    expect($dry->write(function () use (&$ran) {
        $ran++;

        return 'x';
    }))->toBeNull()
        ->and($ran)->toBe(0)
        ->and($real->write(function () use (&$ran) {
            $ran++;

            return 'x';
        }))->toBe('x')
        ->and($ran)->toBe(1);

    $before = Person::query()->count();

    try {
        $real->write(function (): void {
            Person::create(['name' => 'Yarım Kalan']);

            throw new RuntimeException('geri al');
        });
    } catch (RuntimeException) {
    }

    expect(Person::query()->count())->toBe($before);
});

it('finds exactly the same images and counts in a dry run as in a real run', function () {
    $existing = Person::factory()->create(['name' => 'Önceden Aktarılmış']);
    LegacyMap::record('uyeler', '5', $existing, 'h');

    bindDemoPipeline([
        ['1', 'Dosyalı Kişi', 'image/a.webp'],
        ['2', 'Yer Tutuculu Kişi', 'https://placehold.co/400x400?text=YK'],
        ['3', 'Dosyası Eksik Kişi', 'image/yok.webp'],
        ['4', 'Görselsiz Kişi', ''],
        // Already in the ledger: no new row, so no image finding in either mode.
        ['5', 'Önceden Aktarılmış', 'image/yok-degil-ama-onemsiz.webp'],
    ]);

    $this->artisan('mumder:import', ['--dry-run' => true, '--source' => $this->source])->assertExitCode(0);
    expect(Person::query()->count())->toBe(1);

    $this->artisan('mumder:import', ['--source' => $this->source])->assertExitCode(0);
    expect(Person::query()->count())->toBe(5);

    $disk = Storage::disk('local');
    $files = collect($disk->allFiles('import-reports'));
    $dry = (string) $disk->get((string) $files->first(fn (string $f): bool => str_ends_with($f, '-dry-run.md')));
    $real = (string) $disk->get((string) $files->first(fn (string $f): bool => ! str_ends_with($f, '-dry-run.md')));

    $section = fn (string $md, string $heading): string => preg_match('/^## '.preg_quote($heading, '/').'\n(.*?)(?=\n## |\z)/ms', $md, $m) === 1 ? $m[1] : '';
    $tableRow = fn (string $md): string => preg_match('/^\| uyeler \|.*$/m', $md, $m) === 1 ? $m[0] : '';

    expect($section($dry, 'Eksik görseller'))->not->toBe('')
        ->and($section($dry, 'Eksik görseller'))->toBe($section($real, 'Eksik görseller'))
        ->and($section($real, 'Eksik görseller'))->toContain('yer tutucu görsel vardı', 'eksik dosya', 'görsel yok')
        ->and($section($real, 'Eksik görseller'))->not->toContain('Önceden')
        // "Aktarılacak" in the dry run and "Aktarılan" in the real run hold the same number.
        ->and($tableRow($dry))->toBe('| uyeler | 6 | 4 | 2 | 0 | 0 |')
        ->and($tableRow($real))->toBe($tableRow($dry))
        ->and($dry)->toContain('Aktarılacak')
        ->and($real)->not->toContain('Aktarılacak');

    // Only the one new row with a real file got a photo.
    expect(Person::query()->where('name', 'Dosyalı Kişi')->firstOrFail()->getFirstMedia('photo'))->not->toBeNull()
        ->and(Media::query()->count())->toBe(1);
});

/**
 * The "Aktarılmayan tablo ve kolonlar" section of the newest report file.
 */
function notImportedSection(): string
{
    $disk = Storage::disk('local');
    $markdown = $disk->get(collect($disk->allFiles('import-reports'))->sort()->last());

    return Str::before(Str::after($markdown, '## Aktarılmayan tablo ve kolonlar'), "\n## ");
}

it('lists every ignored table and column with its reason and the admin row counts, the same in a dry and a real run', function () {
    DB::connection('legacy')->table('admin_kullanicilar')->insert([
        ['kullanici_adi' => 'deneme-yonetici', 'sifre_hash' => 'x'],
        ['kullanici_adi' => 'deneme-editor', 'sifre_hash' => 'y'],
    ]);
    DB::connection('legacy')->table('admin_giris_denemeleri')->insert(['ip_adresi' => '192.0.2.1', 'kullanici_adi' => 'deneme', 'basarili' => 0]);

    $this->artisan('mumder:import', ['--dry-run' => true, '--source' => $this->source])->assertExitCode(0);
    $dry = notImportedSection();

    Storage::disk('local')->deleteDirectory('import-reports');
    $this->artisan('mumder:import', ['--source' => $this->source])->assertExitCode(0);
    $real = notImportedSection();

    expect($real)->toBe($dry)
        ->and($real)->toContain('`admin_kullanicilar`: tablonun tamamı aktarılmaz · 2 satır')
        ->and($real)->toContain('`admin_giris_denemeleri`: tablonun tamamı aktarılmaz · 1 satır')
        ->and($real)->toContain('`uyeler`: aşağıdaki kolonlar aktarılmaz');

    $ignored = LegacySchema::ignoredColumns();

    expect(array_keys($ignored))->toContain('uyeler', 'uyelik_gorev', 'icerikler', 'admin_kullanicilar', 'admin_giris_denemeleri');

    foreach ($ignored as $table => $columns) {
        foreach ($columns as $column => $reason) {
            expect($real)->toContain("`{$table}.{$column}`: {$reason}");
        }
    }

    // A personal value of an ignored table never reaches the report.
    expect($real)->not->toContain('deneme-yonetici')->not->toContain('192.0.2.1');
});

it('counts the ignored tables as zero when they are empty', function () {
    $this->artisan('mumder:import', ['--dry-run' => true, '--source' => $this->source])->assertExitCode(0);

    expect(notImportedSection())->toContain('`admin_kullanicilar`: tablonun tamamı aktarılmaz · 0 satır');
});
