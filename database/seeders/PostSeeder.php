<?php

namespace Database\Seeders;

use App\Models\Post;
use App\Support\LegacyMedia;
use Database\Seeders\Concerns\ReadsDataFiles;
use Illuminate\Database\Seeder;

class PostSeeder extends Seeder
{
    use ReadsDataFiles;

    public function run(): void
    {
        foreach ($this->readData('posts.json') as $item) {
            if (Post::withTrashed()->where('slug', $item['slug'])->exists()) {
                continue;
            }

            // Website lama tidak mencantumkan tanggal terbit; pakai waktu seeder dijalankan.
            $publishedAt = $item['published_at'];

            if ($item['status'] === Post::STATUS_PUBLISHED && $publishedAt === null) {
                $publishedAt = now();
            }

            Post::firstOrCreate(
                ['slug' => $item['slug']],
                [
                    'type' => $item['type'],
                    'category_id' => null,
                    'title' => $item['title'],
                    'excerpt' => $item['excerpt'],
                    'content' => $item['content'],
                    'cover_path' => $item['cover'] ? LegacyMedia::copy($item['cover']) : null,
                    'author_name' => $item['author_name'],
                    'status' => $item['status'],
                    'published_at' => $publishedAt,
                    'meta_title' => $item['meta_title'],
                    'meta_description' => $item['meta_description'],
                ],
            );
        }
    }
}
