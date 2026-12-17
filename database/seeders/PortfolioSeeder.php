<?php

namespace Database\Seeders;

use App\Models\Portfolio;
use App\Models\PortfolioImage;
use App\Support\LegacyMedia;
use Database\Seeders\Concerns\ReadsDataFiles;
use Illuminate\Database\Seeder;

class PortfolioSeeder extends Seeder
{
    use ReadsDataFiles;

    public function run(): void
    {
        foreach ($this->readData('portfolios.json') as $item) {
            if (Portfolio::withTrashed()->where('slug', $item['slug'])->exists()) {
                continue;
            }

            $portfolio = Portfolio::firstOrCreate(
                ['slug' => $item['slug']],
                [
                    'title' => $item['title'],
                    'category' => $item['category'],
                    'summary' => $item['summary'],
                    'blocks' => LegacyMedia::rewriteMedia($item['blocks'] ?? []),
                    'client' => $item['client'],
                    'location' => $item['location'],
                    'capacity' => $item['capacity'],
                    'year' => $item['year'],
                    'cover_path' => $item['cover'] ? LegacyMedia::copy($item['cover']) : null,
                    'status' => $item['status'],
                    'is_featured' => $item['is_featured'],
                    'sort_order' => $item['sort_order'],
                ],
            );

            foreach ($item['images'] ?? [] as $gambar) {
                $path = LegacyMedia::targetName($gambar['media']);

                if (PortfolioImage::where('portfolio_id', $portfolio->id)->where('image_path', $path)->exists()) {
                    continue;
                }

                PortfolioImage::firstOrCreate(
                    ['portfolio_id' => $portfolio->id, 'image_path' => LegacyMedia::copy($gambar['media'])],
                    ['caption' => $gambar['caption'], 'sort_order' => $gambar['sort_order']],
                );
            }
        }
    }
}
