<?php

namespace Database\Factories;

use App\Enums\BoardType;
use App\Models\Board;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Board>
 */
class BoardFactory extends Factory
{
    protected $model = Board::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => fake()->randomElement(BoardType::cases()),
            'name' => fake('tr_TR')->unique()->words(2, true).' Kurulu',
            'description' => '<p>'.fake('tr_TR')->sentence().'</p>',
        ];
    }
}
