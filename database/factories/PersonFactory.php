<?php

namespace Database\Factories;

use App\Models\Person;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Person>
 */
class PersonFactory extends Factory
{
    protected $model = Person::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake('tr_TR')->name(),
            'title' => fake('tr_TR')->jobTitle(),
            'bio' => '<p>'.fake('tr_TR')->paragraph().'</p>',
            'is_founder' => false,
        ];
    }

    public function founder(): static
    {
        return $this->state(['is_founder' => true]);
    }
}
