<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\PageSection;
use App\Support\LegacyMedia;
use Database\Seeders\Concerns\ReadsDataFiles;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    use ReadsDataFiles;

    public function run(): void
    {
        foreach ($this->readData('pages.json') as $item) {
            $page = Page::withTrashed()->where('key', $item['key'])->first();

            if (! $page) {
                $page = Page::firstOrCreate(
                    ['key' => $item['key']],
                    [
                        'slug' => $item['slug'],
                        'title' => $item['title'],
                        'meta_title' => $item['meta_title'],
                        'meta_description' => $item['meta_description'],
                        'is_published' => $item['is_published'],
                    ],
                );
            }

            foreach ($item['sections'] ?? [] as $urutan => $bagian) {
                $sortOrder = $urutan + 1;

                $ada = PageSection::withTrashed()
                    ->where('page_id', $page->id)
                    ->where('type', $bagian['type'])
                    ->where('sort_order', $sortOrder)
                    ->exists();

                // Blok tunggal (mis. Hero di Beranda) tidak dibuat ulang walau
                // admin sudah mengubah urutannya atau menyembunyikannya.
                if (! $ada && PageSection::isSingleton($page->key, $bagian['type'])) {
                    $ada = PageSection::withTrashed()
                        ->where('page_id', $page->id)
                        ->where('type', $bagian['type'])
                        ->exists();
                }

                if ($ada) {
                    continue;
                }

                PageSection::firstOrCreate(
                    ['page_id' => $page->id, 'type' => $bagian['type'], 'sort_order' => $sortOrder],
                    [
                        'eyebrow' => $bagian['eyebrow'],
                        'heading' => $bagian['heading'],
                        'body' => $bagian['body'],
                        'data' => $bagian['data'] !== null ? LegacyMedia::rewriteMedia($bagian['data']) : null,
                        'media_path' => $bagian['media'] ? LegacyMedia::copy($bagian['media']) : null,
                        'is_visible' => $bagian['is_visible'],
                    ],
                );
            }
        }
    }
}
