<?php

namespace Database\Factories;

use App\Enums\PublishStatus;
use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    protected $model = Event::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake('tr_TR')->unique()->sentence(4),
            'summary' => fake('tr_TR')->optional()->text(200),
            'body' => '<p>'.implode('</p><p>', fake('tr_TR')->paragraphs(2)).'</p>',
            'starts_at' => fake()->dateTimeBetween('+1 week', '+2 months'),
            'location' => fake('tr_TR')->optional()->city(),
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => ['status' => PublishStatus::Published, 'published_at' => now()->subDay()]);
    }

    public function scheduled(): static
    {
        return $this->state(fn () => ['status' => PublishStatus::Published, 'published_at' => now()->addWeek()]);
    }
}
