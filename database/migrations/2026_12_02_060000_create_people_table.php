<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('people', function (Blueprint $table) {
            $table->id();
            $table->string('name', 191)->index();
            $table->string('slug')->unique();
            $table->string('title', 191)->nullable();
            $table->string('photo_alt', 160)->nullable();
            $table->focalPoint('photo');
            $table->longText('bio')->nullable();
            $table->string('linkedin_url', 255)->nullable();
            $table->string('x_url', 255)->nullable();
            $table->string('instagram_url', 255)->nullable();
            $table->string('facebook_url', 255)->nullable();
            $table->boolean('is_founder')->default(false)->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('people');
    }
};
