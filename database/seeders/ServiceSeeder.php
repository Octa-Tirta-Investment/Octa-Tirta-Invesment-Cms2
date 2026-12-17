<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Support\LegacyMedia;
use Database\Seeders\Concerns\ReadsDataFiles;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    use ReadsDataFiles;

    public function run(): void
    {
        foreach ($this->readData('services.json') as $item) {
            if (Service::withTrashed()->where('slug', $item['slug'])->exists()) {
                continue;
            }

            Service::firstOrCreate(
                ['slug' => $item['slug']],
                [
                    'title' => $item['title'],
                    'summary' => $item['summary'],
                    'body' => $item['body'],
                    'features' => $item['features'],
                    'image_path' => $item['media'] ? LegacyMedia::copy($item['media']) : null,
                    'sort_order' => $item['sort_order'],
                    'is_visible' => $item['is_visible'],
                    'show_in_footer' => $item['show_in_footer'],
                ],
            );
        }
    }
}
