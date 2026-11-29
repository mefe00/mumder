<?php

use App\Import\Legacy\LegacyGrants;
use App\Import\Legacy\LegacySchema;
use Database\Seeders\BoardsSeeder;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\Fixtures\Legacy\LegacyDatabase;
use Tests\Fixtures\Legacy\LegacySite;

beforeEach(function () {
    Storage::fake('local');
    LegacyDatabase::fresh();
    $this->seed(BoardsSeeder::class);
    $this->source = LegacySite::make();
});

it('accepts the old schema as it is', function () {
    expect(LegacySchema::assertMatches(DB::connection('legacy')))->toBe([]);
});

it('names a column that has no mapping', function () {
    Schema::connection('legacy')->table('uyeler', fn ($table) => $table->string('linkedin_url')->nullable());

    $messages = LegacySchema::assertMatches(DB::connection('legacy'));

    expect($messages)->toHaveCount(1)
        ->and($messages[0])->toContain('uyeler.linkedin_url');
});

it('names a table that has no mapping', function () {
    Schema::connection('legacy')->create('yeni_tablo', fn ($table) => $table->increments('id'));

    $messages = LegacySchema::assertMatches(DB::connection('legacy'));

    expect($messages)->toHaveCount(1)
        ->and($messages[0])->toContain('yeni_tablo');
});

it('names a missing table and a missing column', function () {
    Schema::connection('legacy')->drop('admin_giris_denemeleri');
    Schema::connection('legacy')->table('icerikler', fn ($table) => $table->dropColumn('baglanti'));

    $messages = implode("\n", LegacySchema::assertMatches(DB::connection('legacy')));

    expect($messages)->toContain('admin_giris_denemeleri')
        ->and($messages)->toContain('icerikler.baglanti');
});

it('lists every legacy column with a mapping or a reason it is not imported', function () {
    expect(array_keys(LegacySchema::COLUMNS))->toBe(['uyeler', 'uyelik_gorev', 'icerikler', 'admin_kullanicilar', 'admin_giris_denemeleri']);

    foreach (LegacySchema::COLUMNS as $table => $columns) {
        foreach ($columns as $column => $decision) {
            if ($decision === 'mapped') {
                continue;
            }

            expect($decision)->toStartWith('ignored:', "{$table}.{$column}")
                ->and(trim(substr($decision, strlen('ignored:'))))->not->toBe('', "{$table}.{$column} needs a reason");
        }
    }
});

it('stops both a real and a dry run before writing anything when a column has no mapping', function (array $options) {
    Schema::connection('legacy')->table('uyeler', fn ($table) => $table->string('linkedin_url')->nullable());
    LegacyDatabase::person();

    $this->artisan('mumder:import', ['--source' => $this->source, ...$options])
        ->expectsOutputToContain('uyeler.linkedin_url')
        ->assertExitCode(1);

    expect(DB::table('legacy_map')->count())->toBe(0)
        ->and(DB::table('people')->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles('import-reports'))->toBe([]);
})->with([
    'real run' => [[]],
    'dry run' => [['--dry-run' => true]],
]);

/**
 * Replaces the source of the grant lines; the sqlite fixture database has no SHOW GRANTS.
 *
 * @param  list<string>|null  $lines
 */
function fakeGrants(?array $lines, ?Throwable $failure = null): void
{
    app()->instance(LegacyGrants::class, new class($lines, $failure) extends LegacyGrants
    {
        /** @param  list<string>|null  $grants */
        public function __construct(private ?array $grants, private ?Throwable $failure) {}

        public function lines(Connection $legacy): ?array
        {
            throw_if($this->failure !== null, $this->failure);

            return $this->grants;
        }
    });
}

it('stops both a real and a dry run before writing anything when the legacy account can write', function (array $options) {
    fakeGrants([
        'GRANT USAGE ON *.* TO `mumder`@`%`',
        'GRANT SELECT, INSERT, DELETE ON `:memory:`.* TO `mumder`@`%`',
    ]);
    LegacyDatabase::person();

    $this->artisan('mumder:import', ['--source' => $this->source, ...$options])
        ->expectsOutputToContain('yazma yetkisi var: INSERT ON `:memory:`.*, DELETE ON `:memory:`.*')
        ->expectsOutputToContain('hiçbir şey aktarılmadı')
        ->assertExitCode(1);

    expect(DB::table('legacy_map')->count())->toBe(0)
        ->and(DB::table('people')->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles('import-reports'))->toBe([]);
})->with([
    'real run' => [[]],
    'dry run' => [['--dry-run' => true]],
]);

it('stops on a global write privilege of the legacy account', function () {
    fakeGrants(['GRANT ALL PRIVILEGES ON *.* TO `root`@`%`']);

    $this->artisan('mumder:import', ['--source' => $this->source])
        ->expectsOutputToContain('ALL PRIVILEGES ON *.*')
        ->assertExitCode(1);
});

it('passes when the legacy account has select only, whatever it may do elsewhere', function () {
    fakeGrants([
        'GRANT USAGE ON *.* TO `mumder`@`%`',
        'GRANT ALL PRIVILEGES ON `mumder`.* TO `mumder`@`%`',
        'GRANT SELECT ON `:memory:`.* TO `mumder`@`%`',
    ]);

    $this->artisan('mumder:import', ['--source' => $this->source])->assertExitCode(0);
});

it('stops when the grants cannot be read', function () {
    fakeGrants(null, new RuntimeException('denied'));

    $this->artisan('mumder:import', ['--source' => $this->source])
        ->expectsOutputToContain('yetkileri okunamadı')
        ->assertExitCode(1);
});

it('skips the grant check on sqlite', function () {
    expect(app(LegacyGrants::class)->lines(DB::connection('legacy')))->toBeNull();
});

it('stops when a table has no mapping', function () {
    Schema::connection('legacy')->create('yeni_tablo', fn ($table) => $table->increments('id'));

    $this->artisan('mumder:import', ['--source' => $this->source])
        ->expectsOutputToContain('yeni_tablo')
        ->assertExitCode(1);
});

it('asks for the seeders when a board is missing', function () {
    DB::table('boards')->where('slug', 'rektorlerimiz')->delete();

    $this->artisan('mumder:import', ['--source' => $this->source])
        ->expectsOutputToContain('Önce php artisan db:seed çalıştırın.')
        ->assertExitCode(1);
});

it('stops when the source folder does not exist', function () {
    $this->artisan('mumder:import', ['--source' => $this->source.'/yok'])
        ->expectsOutputToContain('Kaynak klasörü bulunamadı')
        ->assertExitCode(1);
});

it('stops when the legacy database cannot be opened', function () {
    config(['database.connections.legacy' => [
        'driver' => 'mariadb',
        'host' => '127.0.0.1',
        'port' => 1,
        'database' => 'yok',
        'username' => 'yok',
        'password' => '',
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        'prefix' => '',
    ]]);
    DB::purge('legacy');

    $this->artisan('mumder:import', ['--source' => $this->source])
        ->expectsOutputToContain('Eski veritabanına bağlanılamadı')
        ->assertExitCode(1);
});

it('runs the empty skeleton to the end with exit code 0', function () {
    $this->artisan('mumder:import', ['--source' => $this->source])->assertExitCode(0);

    expect(Storage::disk('local')->allFiles('import-reports'))->toHaveCount(1);
});
