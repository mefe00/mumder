<?php

namespace Database\Factories;

use App\Enums\MenuLocation;
use App\Models\MenuItem;
use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<MenuItem>
 */
class MenuItemFactory extends Factory
{
    protected $model = MenuItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $label = fake('tr_TR')->unique()->words(2, true);

        return [
            'location' => MenuLocation::Header,
            'label' => mb_substr($label, 0, 80),
            'url' => '/'.Str::slug($label, '-', 'tr'),
            'is_button' => false,
        ];
    }

    public function footer(): static
    {
        return $this->state(['location' => MenuLocation::Footer]);
    }

    public function forPage(Page $page): static
    {
        return $this->state(['page_id' => $page->id, 'url' => null]);
    }
}
