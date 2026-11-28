<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('representatives', function (Blueprint $table) {
            $table->id();
            $table->string('scope', 8);
            $table->string('location_name', 100);
            $table->foreignId('person_id')->constrained('people')->restrictOnDelete();
            $table->string('contact_phone', 50)->nullable();
            $table->string('contact_email', 191)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['scope', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('representatives');
    }
};
