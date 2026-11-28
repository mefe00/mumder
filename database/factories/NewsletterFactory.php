<?php

namespace Database\Factories;

use App\Models\Newsletter;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Newsletter>
 */
class NewsletterFactory extends Factory
{
    protected $model = Newsletter::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => 'MÜMDER Bülteni '.fake('tr_TR')->unique()->numberBetween(1, 9999).'. Sayı',
            'issue_date' => fake('tr_TR')->dateTimeBetween('-3 years', 'now')->format('Y-m-d'),
        ];
    }
}
