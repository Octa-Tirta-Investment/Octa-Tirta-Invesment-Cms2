<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Partner;
use App\Models\Portfolio;
use App\Models\Service;
use App\Models\Setting;
use App\Support\PostContent;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class XssTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');

        $this->seed(DatabaseSeeder::class);
    }

    public function test_post_content_menghapus_semua_bentuk_skrip_dan_atribut_berbahaya(): void
    {
        $hasil = PostContent::render(
            '<p onclick="alert(1)">Paragraf aman</p>'
            .'<script>alert("xss")</script>'
            .'<img src="/uploads/posts/foto.png" onerror="alert(2)">'
            .'<a href="javascript:alert(3)">tautan jahat</a>'
            .'<a href="data:text/html;base64,PHNjcmlwdD5hbGVydCgxKTwvc2NyaXB0Pg==">data</a>'
            .'<svg onload="alert(4)"><circle cx="1" cy="1" r="1"></circle></svg>'
            .'<iframe src="https://contoh.com/embed"></iframe>'
            .'<style>body{display:none}</style>'
        );

        $this->assertStringContainsString('<p>Paragraf aman</p>', $hasil);
        $this->assertStringContainsString('<img src="/uploads/posts/foto.png"', $hasil);

        foreach (['<script', 'alert("xss")', 'onclick', 'onerror', 'javascript:', 'data:text/html', '<svg', 'onload', '<iframe', '<style'] as $bahaya) {
            $this->assertStringNotContainsString($bahaya, $hasil, "Masih ada konten berbahaya: {$bahaya}");
        }
    }

    public function test_teks_admin_tampil_ter_escape_di_halaman_publik(): void
    {
        $jahat = '<script>alert("jahat")</script>';

        // Judul bagian Tentang Kami.
        $about = Page::query()->where('key', 'about')->firstOrFail();
        $about->sections()->first()->update([
            'heading' => ['id' => $jahat, 'en' => $jahat],
        ]);

        $this->get('/tentang-kami')
            ->assertOk()
            ->assertSee(e($jahat), false)
            ->assertDontSee($jahat, false);

        // Layanan.
        $service = Service::query()->firstOrFail();
        $service->update([
            'title' => ['id' => 'Layanan <img src=x onerror=alert(1)>', 'en' => 'Service <script>alert(2)</script>'],
            'summary' => ['id' => 'Ringkasan <script>alert(3)</script>', 'en' => 'Summary <script>alert(4)</script>'],
        ]);

        $layanan = $this->get('/layanan')->assertOk()->getContent();
        $this->assertStringNotContainsString('<img src=x onerror=alert(1)>', $layanan);
        $this->assertStringNotContainsString('<script>alert(3)</script>', $layanan);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $layanan);

        // Mitra.
        Partner::query()->firstOrFail()->update(['name' => 'Mitra <script>alert(5)</script>']);
        $beranda = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('<script>alert(5)</script>', $beranda);
        $this->assertStringContainsString('&lt;script&gt;alert(5)&lt;/script&gt;', $beranda);

        // Pengaturan (nama perusahaan & meta deskripsi halaman).
        Setting::set('company_name', [
            'id' => 'PT <script>alert(6)</script>',
            'en' => 'PT <script>alert(7)</script>',
        ], 'umum');
        $page = Page::factory()->create([
            'slug' => 'halaman-xss',
            'title' => ['id' => 'Halaman XSS', 'en' => 'XSS Page'],
            'meta_description' => [
                'id' => 'Aman"><script>alert(8)</script>',
                'en' => 'Safe"><script>alert(9)</script>',
            ],
            'is_published' => true,
        ]);

        $html = $this->get('/halaman/'.$page->slug)->assertOk()->getContent();
        $this->assertStringNotContainsString('<script>alert(6)</script>', $html);
        $this->assertStringNotContainsString('<script>alert(8)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(8)&lt;/script&gt;', $html);
    }

    public function test_blok_portofolio_berisi_html_ditampilkan_sebagai_teks(): void
    {
        $portfolio = Portfolio::factory()->create([
            'slug' => 'proyek-xss',
            'title' => ['id' => 'Proyek <script>alert(1)</script>', 'en' => 'Project <script>alert(1)</script>'],
            'blocks' => [
                [
                    'type' => 'rich_text',
                    'heading' => ['id' => 'Judul <b>tebal</b>', 'en' => 'Heading <b>bold</b>'],
                    'body' => ['id' => 'Isi <img src=x onerror=alert(2)>', 'en' => 'Body <img src=x onerror=alert(2)>'],
                ],
            ],
            'status' => Portfolio::STATUS_PUBLISHED,
        ]);

        $html = $this->get('/portofolio/'.$portfolio->slug)->assertOk()->getContent();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('<img src=x onerror=alert(2)>', $html);
        $this->assertStringContainsString('Proyek &lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringContainsString('Isi &lt;img src=x onerror=alert(2)&gt;', $html);
    }
}
