<?php

namespace Database\Factories;

use App\Models\Page;
use App\Models\PageSection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PageSection>
 */
class PageSectionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'page_id' => Page::factory(),
            'type' => 'rich_text',
            'eyebrow' => null,
            'heading' => ['id' => fake()->sentence(3), 'en' => fake()->sentence(3)],
            'body' => ['id' => fake()->paragraph(), 'en' => fake()->paragraph()],
            'data' => null,
            'media_path' => null,
            'sort_order' => 0,
            'is_visible' => true,
        ];
    }
}
