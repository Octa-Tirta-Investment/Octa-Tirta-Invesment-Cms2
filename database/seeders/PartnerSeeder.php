<?php

namespace Database\Seeders;

use App\Models\Partner;
use App\Support\LegacyMedia;
use Database\Seeders\Concerns\ReadsDataFiles;
use Illuminate\Database\Seeder;

class PartnerSeeder extends Seeder
{
    use ReadsDataFiles;

    public function run(): void
    {
        foreach ($this->readData('partners.json') as $item) {
            $logoTarget = LegacyMedia::targetName($item['media']);

            // Lewati kalau sudah ada: cocok nama, atau cocok file logo (kalau nama sudah diubah admin).
            $ada = Partner::withTrashed()
                ->where('name', $item['name'])
                ->orWhere('logo_path', $logoTarget)
                ->exists();

            if ($ada) {
                continue;
            }

            Partner::firstOrCreate(
                ['name' => $item['name']],
                [
                    'logo_path' => LegacyMedia::copy($item['media']),
                    'caption' => $item['caption'] ?? null,
                    'website_url' => $item['website_url'],
                    'sort_order' => $item['sort_order'],
                    'is_visible' => $item['is_visible'],
                ],
            );
        }
    }
}
