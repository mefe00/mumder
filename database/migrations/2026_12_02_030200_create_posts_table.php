<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('type', 16)->index();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('excerpt', 300)->nullable();
            $table->longText('body');
            $table->string('cover_alt', 160)->nullable();
            $table->focalPoint('cover');
            $table->foreignId('gallery_id')->nullable()->constrained('galleries')->nullOnDelete();
            $table->boolean('is_featured')->default(false)->index();
            $table->dateTime('featured_until')->nullable();
            $table->string('source_url', 500)->nullable();
            $table->foreignId('possible_duplicate_of_id')->nullable()->constrained('posts')->nullOnDelete();
            $table->publishable();
            $table->seo();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
