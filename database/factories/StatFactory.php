<?php

namespace Database\Factories;

use App\Models\Stat;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Stat>
 */
class StatFactory extends Factory
{
    protected $model = Stat::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'label' => fake('tr_TR')->unique()->words(2, true),
            'value' => (string) fake('tr_TR')->numberBetween(1, 999),
            'suffix' => fake('tr_TR')->randomElement([null, '+', '%']),
        ];
    }
}
