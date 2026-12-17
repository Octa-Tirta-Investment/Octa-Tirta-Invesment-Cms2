<?php

namespace Database\Factories;

use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->unique()->words(2, true);

        return [
            'key' => null,
            'slug' => Str::slug($title),
            'title' => ['id' => $title, 'en' => $title],
            'meta_title' => null,
            'meta_description' => null,
            'is_published' => true,
        ];
    }
}
