<?php

namespace Database\Factories;

use App\Enums\FaqCategory;
use App\Models\Faq;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Faq>
 */
class FaqFactory extends Factory
{
    protected $model = Faq::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category' => fake('tr_TR')->randomElement(FaqCategory::cases()),
            'question' => rtrim(fake('tr_TR')->unique()->sentence(6), '.').'?',
            'answer' => '<p>'.fake('tr_TR')->paragraph().'</p>',
        ];
    }

    public function category(FaqCategory $category): static
    {
        return $this->state(['category' => $category]);
    }
}
