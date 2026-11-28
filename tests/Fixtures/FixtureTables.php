<?php

namespace Tests\Fixtures;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Creates the tables behind the test-only fixture models.
 *
 * DDL runs on a second connection so it does not implicitly commit the
 * transaction RefreshDatabase wraps around each test. The tables survive until
 * the next migrate:fresh, so creation is skipped when they already exist.
 */
final class FixtureTables
{
    private const CONNECTION = 'fixture_ddl';

    private static bool $ready = false;

    public static function ensure(): void
    {
        if (self::$ready) {
            return;
        }

        Config::set('database.connections.'.self::CONNECTION, Config::get('database.connections.'.Config::get('database.default')));
        DB::purge(self::CONNECTION);

        $schema = Schema::connection(self::CONNECTION);

        if (! $schema->hasTable('fixture_articles')) {
            $schema->create('fixture_articles', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->string('slug')->unique();
                $table->text('body')->nullable();
                $table->publishable();
                $table->seo();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! $schema->hasTable('fixture_secrets')) {
            $schema->create('fixture_secrets', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->text('secret')->nullable();
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('fixture_items')) {
            $schema->create('fixture_items', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->unsignedInteger('sort_order');
                $table->timestamps();
            });
        }

        self::$ready = true;
    }
}
