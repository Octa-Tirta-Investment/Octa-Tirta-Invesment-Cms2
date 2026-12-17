<?php

namespace Database\Factories;

use App\Models\Partner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Partner>
 */
class PartnerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'logo_path' => 'legacy/contoh-mitra.png',
            'website_url' => null,
            'sort_order' => 0,
            'is_visible' => true,
        ];
    }
}
