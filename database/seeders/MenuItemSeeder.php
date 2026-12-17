<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use App\Models\Page;
use Database\Seeders\Concerns\ReadsDataFiles;
use Illuminate\Database\Seeder;

class MenuItemSeeder extends Seeder
{
    use ReadsDataFiles;

    public function run(): void
    {
        $data = $this->readData('menu_items.json');

        foreach ([MenuItem::LOCATION_HEADER, MenuItem::LOCATION_FOOTER] as $location) {
            foreach ($data[$location] ?? [] as $urutan => $item) {
                $pageId = $item['page'] ? Page::where('key', $item['page'])->value('id') : null;

                $menu = MenuItem::firstOrCreate(
                    ['location' => $location, 'parent_id' => null, 'page_id' => $pageId, 'url' => $item['url']],
                    [
                        'label' => $item['label'],
                        'sort_order' => $urutan + 1,
                        'is_visible' => $item['is_visible'],
                    ],
                );

                foreach ($item['children'] ?? [] as $anakUrutan => $anak) {
                    $anakPageId = $anak['page'] ? Page::where('key', $anak['page'])->value('id') : null;

                    MenuItem::firstOrCreate(
                        ['location' => $location, 'parent_id' => $menu->id, 'page_id' => $anakPageId, 'url' => $anak['url']],
                        [
                            'label' => $anak['label'],
                            'sort_order' => $anakUrutan + 1,
                            'is_visible' => $anak['is_visible'],
                        ],
                    );
                }
            }
        }
    }
}
