<?php

namespace Tests\Feature;

use App\Models\Portfolio;
use App\Models\Post;
use Database\Seeders\MenuItemSeeder;
use Database\Seeders\PageSeeder;
use Database\Seeders\PartnerSeeder;
use Database\Seeders\PersonSeeder;
use Database\Seeders\PortfolioSeeder;
use Database\Seeders\PostSeeder;
use Database\Seeders\ServiceSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');

        $this->seed([
            SettingSeeder::class,
            PartnerSeeder::class,
            PersonSeeder::class,
            ServiceSeeder::class,
            PortfolioSeeder::class,
            PostSeeder::class,
            PageSeeder::class,
            MenuItemSeeder::class,
        ]);
    }

    public function test_semua_halaman_publik_indonesia_dan_inggris_bisa_dibuka(): void
    {
        $portfolio = Portfolio::query()->published()->firstOrFail();
        $post = Post::query()->published()->firstOrFail();

        $halaman = [
            '/',
            '/tentang-kami',
            '/manajemen',
            '/tim-ahli',
            '/layanan',
            '/portofolio',
            "/portofolio/{$portfolio->slug}",
            '/blog',
            "/blog/{$post->slug}",
            '/hubungi-kami',
            '/sitemap.xml',
        ];

        foreach ($halaman as $url) {
            $response = $this->get($url);

            $this->assertSame(200, $response->status(), "Halaman publik gagal dibuka: {$url}");
        }

        $halamanInggris = [
            '/en',
            '/en/tentang-kami',
            '/en/manajemen',
            '/en/tim-ahli',
            '/en/layanan',
            '/en/portofolio',
            "/en/portofolio/{$portfolio->slug}",
            '/en/blog',
            "/en/blog/{$post->slug}",
            '/en/hubungi-kami',
        ];

        foreach ($halamanInggris as $url) {
            $response = $this->get($url);

            $this->assertSame(200, $response->status(), "Halaman publik Inggris gagal dibuka: {$url}");
        }
    }
}
