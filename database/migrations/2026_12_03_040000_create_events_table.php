<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('summary', 300)->nullable();
            $table->longText('body');
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at')->nullable();
            $table->string('location', 255)->nullable();
            $table->string('map_url', 500)->nullable();
            $table->string('registration_url', 500)->nullable();
            $table->string('cover_alt', 160)->nullable();
            $table->focalPoint('cover');
            $table->foreignId('possible_duplicate_of_id')->nullable()->constrained('events')->nullOnDelete();
            $table->publishable();
            $table->seo();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
