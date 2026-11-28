<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partner_institutions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('logo_alt', 160)->nullable();
            $table->focalPoint('logo');
            $table->string('category', 100)->nullable()->index();
            $table->text('benefit')->nullable();
            $table->string('url', 500)->nullable();
            $table->date('valid_until')->nullable();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_institutions');
    }
};
