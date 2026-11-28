<?php

namespace Database\Factories;

use App\Enums\ConsentType;
use App\Models\ConsentText;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ConsentText>
 */
class ConsentTextFactory extends Factory
{
    protected $model = ConsentText::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => ConsentType::Contact,
            'body' => '<p>'.implode('</p><p>', fake('tr_TR')->paragraphs(3)).'</p>',
        ];
    }

    public function ofType(ConsentType $type): static
    {
        return $this->state(['type' => $type]);
    }

    public function published(): static
    {
        return $this->state(fn () => ['published_at' => now()->subDay()]);
    }
}
