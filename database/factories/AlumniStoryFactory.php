<?php

namespace Database\Factories;

use App\Enums\PublishStatus;
use App\Models\AlumniStory;
use App\Models\Alumnus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AlumniStory>
 */
class AlumniStoryFactory extends Factory
{
    protected $model = AlumniStory::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'alumni_id' => Alumnus::factory(),
            'title' => fake('tr_TR')->unique()->sentence(5),
            'excerpt' => fake('tr_TR')->text(200),
            'body' => '<p>'.implode('</p><p>', fake('tr_TR')->paragraphs(3)).'</p>',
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
