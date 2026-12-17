<?php

namespace Database\Factories;

use App\Models\Person;
use App\Models\PersonPlacement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PersonPlacement>
 */
class PersonPlacementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'person_id' => Person::factory(),
            'group' => PersonPlacement::GROUP_MANAGEMENT,
            'position_title' => ['id' => fake()->jobTitle(), 'en' => fake()->jobTitle()],
            'level' => 1,
            'sort_order' => 0,
            'photo_override_path' => null,
            'is_visible' => true,
        ];
    }
}
