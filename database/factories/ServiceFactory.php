<?php

namespace Database\Factories;

use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->unique()->words(3, true);

        return [
            'slug' => Str::slug($title),
            'title' => ['id' => $title, 'en' => $title],
            'summary' => ['id' => fake()->sentence(), 'en' => fake()->sentence()],
            'body' => null,
            'features' => null,
            'image_path' => null,
            'sort_order' => 0,
            'is_visible' => true,
            'show_in_footer' => false,
        ];
    }
}
