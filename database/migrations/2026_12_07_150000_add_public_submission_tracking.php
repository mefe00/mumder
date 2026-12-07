<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['form_submissions', 'membership_applications', 'scholarship_applications'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->uuid('submission_token')->nullable()->unique();
                $table->string('notice_status', 16)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->dropUnique(['submission_token']);
                $table->dropColumn(['submission_token', 'notice_status']);
            });
        }
    }
};
