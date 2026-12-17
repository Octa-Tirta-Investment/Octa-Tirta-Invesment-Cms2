<?php

namespace Database\Factories;

use App\Models\Portfolio;
use App\Models\PortfolioImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PortfolioImage>
 */
class PortfolioImageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'portfolio_id' => Portfolio::factory(),
            'image_path' => 'legacy/contoh-galeri.jpeg',
            'caption' => null,
            'sort_order' => 0,
        ];
    }
}
