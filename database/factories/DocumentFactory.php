<?php

namespace Database\Factories;

use App\Enums\DocumentCategory;
use App\Models\Document;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
{
    protected $model = Document::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category' => fake('tr_TR')->randomElement(DocumentCategory::cases()),
            'title' => fake('tr_TR')->unique()->sentence(3),
            'year' => fake('tr_TR')->numberBetween(2015, 2026),
        ];
    }
}
