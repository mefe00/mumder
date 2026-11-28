<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_applications', function (Blueprint $table) {
            $table->id();

            // Personal. Encrypted columns hold ciphertext, hence text.
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('email', 191)->index();
            $table->text('phone');
            $table->text('national_id');
            $table->smallInteger('birth_year')->unsigned()->nullable();

            // School
            $table->string('faculty', 150);
            $table->string('department', 150);
            $table->smallInteger('graduation_year')->unsigned()->nullable();
            $table->string('student_number', 50)->nullable();

            // Work and address
            $table->string('profession', 150)->nullable();
            $table->string('organization', 150)->nullable();
            $table->string('city', 100);
            $table->string('country', 100)->default('Türkiye');
            $table->text('address')->nullable();

            $table->boolean('wants_newsletter')->default(false);
            $table->applicationColumns();

            // Conversion to a member (SPEC §2)
            $table->dateTime('approved_at')->nullable();
            $table->string('member_number', 20)->nullable()->unique();
            $table->foreignId('person_id')->nullable()->constrained('people')->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_applications');
    }
};
