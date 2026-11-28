<?php

namespace Database\Factories;

use App\Models\Redirect;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Redirect>
 */
class RedirectFactory extends Factory
{
    protected $model = Redirect::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $slug = Str::slug(fake('tr_TR')->unique()->words(3, true), '-', 'tr');

        return [
            'from_path' => "/eski/{$slug}.html",
            'to_path' => "/yeni/{$slug}",
            'status_code' => 301,
        ];
    }
}
