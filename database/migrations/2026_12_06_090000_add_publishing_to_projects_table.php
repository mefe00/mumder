<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Projects get the shared publish lifecycle (`status` draft/published + `published_at`). The
 * `publishable()` macro owns the `status` column name, so the existing progress value
 * (yuruyor / tamamlandi / askida) moves to `progress`. Projects that already exist stay visible:
 * they are marked published as of their creation date.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->renameColumn('status', 'progress');
        });

        // The index keeps its old name after the column rename; free the name for the new `status` index.
        Schema::table('projects', function (Blueprint $table) {
            $table->renameIndex('projects_status_index', 'projects_progress_index');
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->publishable();
        });

        DB::table('projects')->update([
            'status' => 'published',
            'published_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)'),
        ]);
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropIndex('projects_status_index');
            $table->dropIndex('projects_published_at_index');
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['status', 'published_at']);
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->renameIndex('projects_progress_index', 'projects_status_index');
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->renameColumn('progress', 'status');
        });
    }
};
