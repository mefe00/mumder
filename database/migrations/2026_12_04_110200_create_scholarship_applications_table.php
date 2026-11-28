<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scholarship_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scholarship_period_id')->constrained('scholarship_periods')->restrictOnDelete();

            // Personal. Encrypted columns hold ciphertext, hence text.
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('email', 191)->index();
            $table->text('phone');
            $table->text('national_id');
            $table->text('birth_date');

            // School
            $table->string('faculty', 150);
            $table->string('department', 150);
            $table->unsignedTinyInteger('class_year');
            $table->decimal('gpa', 3, 2)->nullable();
            $table->string('student_number', 50);

            // Family and income
            $table->text('address');
            $table->text('family_monthly_income');
            $table->text('household_size');
            $table->text('family_details');

            // Other scholarships
            $table->boolean('has_other_scholarship')->default(false);
            $table->text('other_scholarship_details')->nullable();

            $table->text('statement');
            $table->applicationColumns();
            $table->timestamps();

            $table->index('faculty');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scholarship_applications');
    }
};
