<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scholarship_periods', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->dateTime('opens_at');
            $table->dateTime('closes_at');
            $table->timestamps();

            $table->index(['opens_at', 'closes_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scholarship_periods');
    }
};
