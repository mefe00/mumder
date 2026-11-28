<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Fixtures\FixtureTables;

/**
 * Names of the tables in the test database. Schema::getTables() alone lists every schema the
 * database user can see, so it is limited to the current one.
 *
 * @return list<string>
 */
function tablesInTestDatabase(): array
{
    return array_column(Schema::getTables(schema: DB::getDatabaseName()), 'name');
}

/**
 * SPEC §2: every migration is reversible. Runs against the test database itself and restores the
 * schema afterwards. The DDL commits the transaction RefreshDatabase opened for this test, so the
 * test builds the schema up again in "finally" and never leaves the next test without tables.
 */
it('rolls every migration back and leaves no table behind', function () {
    try {
        $this->artisan('migrate:fresh')->assertExitCode(0);
        expect(tablesInTestDatabase())->toContain('users', 'settings', 'form_submissions');

        $this->artisan('migrate:rollback', ['--step' => 999])->assertExitCode(0);

        // Only Laravel's own bookkeeping table may remain: the settings migrations (database/settings)
        // are rolled back through the same command, and their rows live in the dropped "settings" table.
        expect(tablesInTestDatabase())->toBe(['migrations'])
            ->and(DB::table('migrations')->count())->toBe(0);
    } finally {
        $this->artisan('migrate')->assertExitCode(0);

        // migrate:fresh dropped the fixture tables as well; let the next fixture user create them again.
        (new ReflectionProperty(FixtureTables::class, 'ready'))->setValue(null, false);
    }

    expect(tablesInTestDatabase())->toContain('users', 'settings', 'form_submissions');
});
