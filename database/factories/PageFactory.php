<?php

namespace Database\Factories;

use App\Enums\PageTemplate;
use App\Enums\PublishStatus;
use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    protected $model = Page::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake('tr_TR')->unique()->sentence(3),
            'body' => '<p>'.implode('</p><p>', fake('tr_TR')->paragraphs(2)).'</p>',
            'template' => PageTemplate::Default,
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => ['status' => PublishStatus::Published, 'published_at' => now()->subDay()]);
    }
}
