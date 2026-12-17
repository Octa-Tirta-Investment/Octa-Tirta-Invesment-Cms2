<?php

namespace Database\Factories;

use App\Models\Post;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->unique()->sentence(4);

        return [
            'type' => Post::TYPE_ARTIKEL,
            'category_id' => null,
            'slug' => Str::slug($title),
            'title' => ['id' => $title, 'en' => $title],
            'excerpt' => null,
            'content' => ['id' => '<p>Isi contoh.</p>', 'en' => '<p>Sample content.</p>'],
            'cover_path' => null,
            'author_name' => null,
            'status' => Post::STATUS_DRAFT,
            'published_at' => null,
            'meta_title' => null,
            'meta_description' => null,
            'created_by' => null,
            'updated_by' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Post::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ]);
    }
}
