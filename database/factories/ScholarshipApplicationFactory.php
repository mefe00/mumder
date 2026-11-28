<?php

namespace Database\Factories;

use App\Enums\ApplicationStatus;
use App\Enums\ConsentType;
use App\Models\ConsentText;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScholarshipApplication>
 */
class ScholarshipApplicationFactory extends Factory
{
    protected $model = ScholarshipApplication::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $faker = fake('tr_TR');
        $hasOther = $faker->boolean(25);

        return [
            'scholarship_period_id' => ScholarshipPeriod::factory(),
            'first_name' => $faker->firstName(),
            'last_name' => $faker->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => $faker->phoneNumber(),
            'national_id' => (string) $faker->numerify('###########'),
            'birth_date' => $faker->dateTimeBetween('-26 years', '-18 years')->format('Y-m-d'),
            'faculty' => $faker->randomElement(['Mühendislik', 'Hukuk', 'Tıp', 'İktisadi ve İdari Bilimler', 'Fen-Edebiyat']),
            'department' => $faker->randomElement(['Makine', 'Bilgisayar', 'İşletme', 'Kamu Hukuku', 'Matematik']),
            'class_year' => $faker->numberBetween(1, 6),
            'gpa' => $faker->randomFloat(2, 2, 4),
            'student_number' => (string) $faker->numerify('########'),
            'address' => $faker->address(),
            'family_monthly_income' => (string) $faker->numberBetween(12000, 60000),
            'household_size' => (string) $faker->numberBetween(2, 8),
            'family_details' => $faker->paragraph(),
            'has_other_scholarship' => $hasOther,
            'other_scholarship_details' => $hasOther ? 'KYK bursu' : null,
            'statement' => $faker->paragraphs(2, true),
            'status' => ApplicationStatus::New,
            'consent_text_id' => ConsentText::factory()->published()->ofType(ConsentType::Scholarship),
            'consented_at' => now(),
        ];
    }
}
