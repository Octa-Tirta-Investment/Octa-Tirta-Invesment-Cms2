<?php

namespace Database\Factories;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Setting>
 */
class SettingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'group' => 'umum',
            'key' => 'kunci_'.fake()->unique()->lexify('??????'),
            'value' => ['id' => fake()->sentence(), 'en' => fake()->sentence()],
        ];
    }
}
