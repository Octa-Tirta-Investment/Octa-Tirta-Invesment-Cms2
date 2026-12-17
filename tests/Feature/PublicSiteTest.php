<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var array<string, array{env: mixed, server: mixed}>
     */
    private array $envCadangan = [];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');

        $this->setEnv('ADMIN_EMAIL', 'admin@octa.test');
        $this->setEnv('ADMIN_PASSWORD', 'RahasiaSekali#2026');

        $this->seed(DatabaseSeeder::class);
    }

    protected function tearDown(): void
    {
        foreach ($this->envCadangan as $key => $nilai) {
            $_ENV[$key] = $nilai['env'];
            $_SERVER[$key] = $nilai['server'];
        }

        $this->envCadangan = [];

        parent::tearDown();
    }

    private function setEnv(string $key, string $value): void
    {
        if (! array_key_exists($key, $this->envCadangan)) {
            $this->envCadangan[$key] = [
                'env' => $_ENV[$key] ?? null,
                'server' => $_SERVER[$key] ?? null,
            ];
        }

        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }

    public function test_beranda_indonesia_status_200(): void
    {
        $this->get('/')->assertOk()->assertSee('Cakrawala Masa Depan Solusi Air & Limbah Berkelanjutan');
    }

    public function test_beranda_inggris_status_200(): void
    {
        $this->get('/en')->assertOk()->assertSee('The Future Horizon of Sustainable Water & Waste Solutions');
    }

    public function test_beranda_memakai_data_dari_database(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        // menu header dari database
        $response->assertSee('Beranda');
        $response->assertSee('Tentang Kami');
        $response->assertSee('Tim Ahli');
        // judul bagian dari database
        $response->assertSee('PORTOFOLIO');
        $response->assertSee('Perusahaan yang Bekerja Sama');
        // mitra dari database
        $response->assertSee('Badan Industri Mineral');
        $response->assertSee('Mandiri');
        // footer dari database
        $response->assertSee('Tautan Cepat');
        $response->assertSee('Instalasi WTP, STP, WWTP');
        $response->assertSee('office@octa818.com');
        // nomor WhatsApp dari keputusan K-01
        $response->assertSee('https://wa.me/628151884883', false);
        // tahun hak cipta otomatis
        $response->assertSee('© '.now()->year.' PT. Octa Tirta Investment • All Rights Reserved', false);
        // bahasa Inggris aktif di /en ditandai
        $response->assertSee('href="'.url('/en').'"', false);
    }

    public function test_beranda_inggris_memakai_teks_inggris_dari_database(): void
    {
        $response = $this->get('/en');

        $response->assertOk();
        $response->assertSee('About Us');
        $response->assertSee('OUR PARTNERS');
        $response->assertSee('Quick Links');
        $response->assertSee('Services');
        $response->assertSee('Contact Us');
        $response->assertSee('Water & Wastewater Engineering Solutions With Sustainable Technology.');
        $response->assertDontSee('Perusahaan yang Bekerja Sama');
    }

    public function test_skrip_terjemahan_lama_sudah_dilepas(): void
    {
        $response = $this->get('/');

        $response->assertDontSee('setLanguage', false);
        $response->assertDontSee('langData', false);
        $response->assertDontSee('data-lang', false);
    }

    public function test_semua_redirect_301_website_lama(): void
    {
        $peta = [
            '/index.html' => '/',
            '/tentang.html' => '/tentang-kami',
            '/Manajemen.html' => '/manajemen',
            '/tim_ahli.html' => '/tim-ahli',
            '/portofolio.html' => '/portofolio',
            '/layanan.html' => '/layanan',
            '/blog.html' => '/blog',
            '/hubungi.html' => '/hubungi-kami',
        ];

        foreach ($peta as $lama => $baru) {
            $this->get($lama)->assertStatus(301)->assertRedirect(url($baru));
        }
    }

    public function test_gambar_lazy_load_kecuali_logo_header(): void
    {
        $html = $this->get('/')->getContent();

        // logo header (bagian paling atas) tidak memakai loading="lazy"
        $this->assertMatchesRegularExpression(
            '/<img src="[^"]*logo-white\.png"(?:(?!loading=)[^>])*>/s',
            $html
        );
        // 2 kartu orang + 4 sertifikat + 12 mitra + 1 logo footer = 19 gambar lazy
        $this->assertSame(19, substr_count($html, 'loading="lazy"'));
    }

    public function test_halaman_tidak_dikenal_404(): void
    {
        $this->get('/tidak-ada')->assertNotFound();
    }
}
