<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Portfolio;
use App\Models\Post;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');

        $this->seed(DatabaseSeeder::class);
    }

    public function test_sitemap_memuat_halaman_tulisan_dan_proyek_terbit_id_dan_en(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $this->assertStringContainsString('xml', strtolower((string) $response->headers->get('content-type')));
        $response->assertSee('<?xml version="1.0" encoding="UTF-8"?>', false);
        $response->assertSee('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', false);

        foreach (['/', '/en', '/tentang-kami', '/en/tentang-kami', '/manajemen', '/layanan', '/portofolio', '/blog'] as $path) {
            $response->assertSee('<loc>'.url($path).'</loc>', false);
        }

        foreach (Post::query()->published()->get() as $post) {
            $response->assertSee('<loc>'.url('/blog/'.$post->slug).'</loc>', false);
            $response->assertSee('<loc>'.url('/en/blog/'.$post->slug).'</loc>', false);
        }

        $portfolio = Portfolio::query()->published()->firstOrFail();
        $response->assertSee('<loc>'.url('/portofolio/'.$portfolio->slug).'</loc>', false);
        $response->assertSee('<loc>'.url('/en/portofolio/'.$portfolio->slug).'</loc>', false);
    }

    public function test_sitemap_tidak_memuat_draf_sampah_halaman_belum_terbit_dan_pratinjau(): void
    {
        $postDraf = Post::factory()->create([
            'slug' => 'tulisan-draf-rahasia',
            'status' => Post::STATUS_DRAFT,
        ]);

        $postSampah = Post::factory()->published()->create(['slug' => 'tulisan-sampah-rahasia']);
        $postSampah->delete();

        $halamanDraf = Page::factory()->create([
            'slug' => 'halaman-draf-rahasia',
            'is_published' => false,
        ]);

        $halamanTerbit = Page::factory()->create([
            'slug' => 'halaman-baru-terbit',
            'title' => ['id' => 'Halaman Baru', 'en' => 'New Page'],
            'is_published' => true,
        ]);

        $proyekDraf = Portfolio::factory()->create([
            'slug' => 'proyek-draf-rahasia',
            'status' => Portfolio::STATUS_DRAFT,
        ]);

        $proyekSampah = Portfolio::factory()->create([
            'slug' => 'proyek-sampah-rahasia',
            'status' => Portfolio::STATUS_PUBLISHED,
        ]);
        $proyekSampah->delete();

        $response = $this->get('/sitemap.xml')->assertOk();
        $html = $response->getContent();

        $this->assertStringNotContainsString('tulisan-draf-rahasia', $html);
        $this->assertStringNotContainsString('tulisan-sampah-rahasia', $html);
        $this->assertStringNotContainsString('halaman-draf-rahasia', $html);
        $this->assertStringNotContainsString('proyek-draf-rahasia', $html);
        $this->assertStringNotContainsString('proyek-sampah-rahasia', $html);
        $this->assertStringNotContainsString('/pratinjau', $html);

        $response->assertSee('<loc>'.url('/halaman/'.$halamanTerbit->slug).'</loc>', false);
        $response->assertSee('<loc>'.url('/en/halaman/'.$halamanTerbit->slug).'</loc>', false);

        // Pastikan variabel lokal tidak dianggap tidak terpakai.
        $this->assertFalse($postDraf->isPublished());
        $this->assertFalse($halamanDraf->is_published);
        $this->assertSame(Portfolio::STATUS_DRAFT, $proyekDraf->status);
    }
}
