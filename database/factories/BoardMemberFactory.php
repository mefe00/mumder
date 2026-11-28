<?php

namespace Database\Factories;

use App\Models\Board;
use App\Models\BoardMember;
use App\Models\Person;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BoardMember>
 */
class BoardMemberFactory extends Factory
{
    protected $model = BoardMember::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'person_id' => Person::factory(),
            'board_id' => Board::factory(),
            'role' => fake('tr_TR')->randomElement(['Başkan', 'Üye', 'Sayman', 'Başkan Yardımcısı']),
            'is_chair' => false,
            'term_start' => null,
            'term_end' => null,
        ];
    }

    public function chair(): static
    {
        return $this->state(['role' => 'Başkan', 'is_chair' => true]);
    }

    public function term(?int $start, ?int $end): static
    {
        return $this->state(['term_start' => $start, 'term_end' => $end]);
    }
}
