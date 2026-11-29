<?php

namespace Database\Factories;

use App\Enums\ProjectStatus;
use App\Enums\PublishStatus;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    protected $model = Project::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake('tr_TR')->unique()->words(3, true),
            'summary' => fake('tr_TR')->optional()->text(200),
            'body' => '<p>'.implode('</p><p>', fake('tr_TR')->paragraphs(2)).'</p>',
            'progress' => fake()->randomElement(ProjectStatus::cases()),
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
