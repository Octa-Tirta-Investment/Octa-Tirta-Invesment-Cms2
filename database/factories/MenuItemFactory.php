<?php

namespace Database\Factories;

use App\Models\MenuItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MenuItem>
 */
class MenuItemFactory extends Factory
{
    public function definition(): array
    {
        $label = fake()->unique()->word();

        return [
            'location' => MenuItem::LOCATION_HEADER,
            'parent_id' => null,
            'label' => ['id' => $label, 'en' => $label],
            'page_id' => null,
            'url' => '#',
            'sort_order' => 0,
            'is_visible' => true,
        ];
    }
}
