<?php

namespace Database\Factories;

use App\Models\Alumnus;
use App\Models\Person;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Alumnus>
 */
class AlumnusFactory extends Factory
{
    protected $model = Alumnus::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'person_id' => Person::factory(),
            'faculty' => fake('tr_TR')->randomElement(['Hukuk Fakültesi', 'Tıp Fakültesi', 'Mühendislik Fakültesi', 'İktisat Fakültesi']),
            'department' => fake('tr_TR')->words(2, true),
            'graduation_year' => fake()->numberBetween(1980, 2024),
            'current_position' => fake('tr_TR')->jobTitle(),
            'is_featured' => false,
        ];
    }

    public function featured(): static
    {
        return $this->state(['is_featured' => true]);
    }
}
