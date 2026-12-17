<?php

namespace Database\Factories;

use App\Models\Portfolio;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Portfolio>
 */
class PortfolioFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->unique()->words(3, true);

        return [
            'slug' => Str::slug($title),
            'title' => ['id' => $title, 'en' => $title],
            'category' => ['id' => 'MESIN', 'en' => 'MACHINE'],
            'summary' => ['id' => fake()->sentence(), 'en' => fake()->sentence()],
            'blocks' => [],
            'client' => null,
            'location' => null,
            'capacity' => null,
            'year' => null,
            'cover_path' => null,
            'status' => Portfolio::STATUS_PUBLISHED,
            'is_featured' => false,
            'sort_order' => 0,
        ];
    }
}
