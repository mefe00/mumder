<?php

namespace Database\Factories;

use App\Enums\RepresentativeScope;
use App\Models\Person;
use App\Models\Representative;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Representative>
 */
class RepresentativeFactory extends Factory
{
    protected $model = Representative::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'scope' => RepresentativeScope::Province,
            'location_name' => fake('tr_TR')->city(),
            'person_id' => Person::factory(),
            'contact_phone' => fake('tr_TR')->phoneNumber(),
            'contact_email' => fake('tr_TR')->safeEmail(),
        ];
    }

    public function country(): static
    {
        return $this->state(['scope' => RepresentativeScope::Country, 'location_name' => fake('tr_TR')->country()]);
    }
}
