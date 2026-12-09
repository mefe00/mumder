<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visual_layouts', function (Blueprint $table): void {
            $table->id();
            $table->string('target', 48)->unique();
            $table->json('draft')->nullable();
            $table->json('published')->nullable();
            $table->unsignedInteger('revision')->default(0);
            $table->timestamps();
        });

        Schema::create('visual_layout_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('visual_layout_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->json('sections');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visual_layout_versions');
        Schema::dropIfExists('visual_layouts');
    }
};
