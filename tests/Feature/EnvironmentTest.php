<?php

use Illuminate\Support\Facades\DB;

it('runs on PHP 8.3 or newer', fn () => expect(PHP_VERSION_ID)->toBeGreaterThanOrEqual(80300));

it('has the required PHP extension', fn (string $ext) => expect(extension_loaded($ext))->toBeTrue())
    ->with(['intl', 'gd', 'pdo_mysql', 'mbstring', 'fileinfo', 'zip', 'exif', 'bcmath']);

it('can encode WebP with GD', fn () => expect(gd_info()['WebP Support'] ?? false)->toBeTrue());

it('uses the test database', fn () => expect(DB::connection()->getDatabaseName())->toStartWith('mumder_test'));

it('talks to MariaDB with Turkish collation', function () {
    expect(DB::selectOne('select version() as v')->v)->toContain('MariaDB');
    expect(DB::selectOne('select @@collation_database as c')->c)->toBe('utf8mb4_turkish_ci');
});

it('uses Turkish locale and Istanbul time', function () {
    expect(app()->getLocale())->toBe('tr');
    expect(config('app.timezone'))->toBe('Europe/Istanbul');
});

it('serves the health route', fn () => $this->get('/up')->assertOk());
