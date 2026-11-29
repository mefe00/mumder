<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ledger of the legacy import: which old row became which new record.
        Schema::create('legacy_map', function (Blueprint $table) {
            $table->id();
            $table->string('source_table', 40);
            $table->string('source_key', 100);
            $table->string('target_type');
            $table->unsignedBigInteger('target_id');
            $table->char('source_hash', 64);
            $table->dateTime('imported_at');
            $table->timestamps();

            $table->unique(['source_table', 'source_key', 'target_type']);
            $table->index(['target_type', 'target_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legacy_map');
    }
};
