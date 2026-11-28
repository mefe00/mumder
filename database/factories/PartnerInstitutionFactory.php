<?php

namespace Database\Factories;

use App\Models\PartnerInstitution;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PartnerInstitution>
 */
class PartnerInstitutionFactory extends Factory
{
    protected $model = PartnerInstitution::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake('tr_TR')->unique()->company(),
            'category' => fake('tr_TR')->randomElement(['Sağlık', 'Eğitim', 'Konaklama', 'Alışveriş']),
            'benefit' => fake('tr_TR')->sentence(8),
            'url' => null,
            'valid_until' => null,
        ];
    }

    public function expired(): static
    {
        return $this->state(fn () => ['valid_until' => today()->subDay()]);
    }
}
