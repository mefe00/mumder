<?php

namespace Database\Factories;

use App\Enums\PostType;
use App\Enums\PublishStatus;
use App\Models\Post;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    protected $model = Post::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => fake()->randomElement(PostType::cases()),
            'title' => fake()->unique()->sentence(6),
            'excerpt' => fake()->optional()->text(200),
            'body' => '<p>'.implode('</p><p>', fake()->paragraphs(3)).'</p>',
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
