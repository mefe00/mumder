<?php

namespace Database\Factories;

use App\Enums\ApplicationStatus;
use App\Enums\ConsentType;
use App\Models\ConsentText;
use App\Models\MembershipApplication;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MembershipApplication>
 */
class MembershipApplicationFactory extends Factory
{
    protected $model = MembershipApplication::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $faker = fake('tr_TR');

        return [
            'first_name' => $faker->firstName(),
            'last_name' => $faker->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => $faker->phoneNumber(),
            'national_id' => (string) $faker->numerify('###########'),
            'birth_year' => $faker->numberBetween(1960, 2003),
            'faculty' => $faker->randomElement(['Mühendislik', 'Hukuk', 'Tıp', 'İktisadi ve İdari Bilimler', 'Fen-Edebiyat']),
            'department' => $faker->randomElement(['Makine', 'Bilgisayar', 'İşletme', 'Kamu Hukuku', 'Matematik']),
            'graduation_year' => $faker->numberBetween(1985, 2025),
            'student_number' => (string) $faker->numerify('########'),
            'profession' => $faker->jobTitle(),
            'organization' => $faker->company(),
            'city' => $faker->city(),
            'country' => 'Türkiye',
            'address' => $faker->address(),
            'wants_newsletter' => $faker->boolean(),
            'status' => ApplicationStatus::New,
            'consent_text_id' => ConsentText::factory()->published()->ofType(ConsentType::Membership),
            'consented_at' => now(),
        ];
    }
}
