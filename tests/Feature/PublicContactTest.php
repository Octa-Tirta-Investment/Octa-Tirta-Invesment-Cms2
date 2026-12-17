<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Setting;
use Database\Seeders\MenuItemSeeder;
use Database\Seeders\PageSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicContactTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');

        $this->seed([SettingSeeder::class, PageSeeder::class, MenuItemSeeder::class]);
    }

    public function test_halaman_hubungi_kami_menampilkan_kartu_dari_pengaturan(): void
    {
        $response = $this->get('/hubungi-kami');

        $response->assertOk();
        $response->assertSee('Hubungi Kami');
        $response->assertSee('Kami siap membantu Anda. Hubungi kami melalui channel di bawah ini.');
        $response->assertSee('Kunjungi Channel');
        $response->assertSee('Tel: 0815-188-4883');
        $response->assertSee('https://wa.me/628151884883', false);
        $response->assertSee('https://youtube.com', false);
        $response->assertSee('office@octa818.com');
        $response->assertSee('https://mail.google.com/mail/?view=cm&amp;fs=1&amp;to=office@octa818.com', false);
        $response->assertSee('Chat Sekarang');
        $response->assertSee('Kirim Email');
    }

    public function test_versi_inggris_memakai_label_inggris(): void
    {
        $response = $this->get('/en/hubungi-kami');

        $response->assertOk();
        $response->assertSee('Contact Us');
        $response->assertSee('We are ready to help you. Contact us through the channels below.');
        $response->assertSee('Visit Channel');
        $response->assertSee('Visit');
        $response->assertSee('Chat Now');
        $response->assertSee('Send Email');
        $response->assertDontSee('Kunjungi Channel');
        $response->assertDontSee('Kirim Email');
    }

    public function test_mengubah_kontak_di_pengaturan_mengubah_header_footer_dan_hubungi_kami(): void
    {
        Setting::set('company_name', ['id' => 'PT. OCTA TIRTA UJI', 'en' => 'PT. OCTA TIRTA TEST'], 'umum');
        Setting::set('email', 'kontak@baru.test', 'kontak');
        Setting::set('phone_display', '0899-111-222', 'kontak');
        Setting::set('whatsapp_number', '0899-111-222', 'kontak');

        $beranda = $this->get('/')->assertOk();
        $beranda->assertSee('PT. OCTA TIRTA UJI');          // header + footer
        $beranda->assertSee('kontak@baru.test');            // footer
        $beranda->assertSee('0899-111-222');                // footer
        $beranda->assertSee('https://wa.me/62899111222', false);
        $beranda->assertDontSee('office@octa818.com');
        $beranda->assertDontSee('0815-188-4883');

        $kontak = $this->get('/hubungi-kami')->assertOk();
        $kontak->assertSee('kontak@baru.test');
        $kontak->assertSee('Tel: 0899-111-222');
        $kontak->assertSee('https://wa.me/62899111222', false);
        $kontak->assertSee('to=kontak@baru.test', false);
        $kontak->assertDontSee('office@octa818.com');
        $kontak->assertDontSee('0815-188-4883');

        $this->get('/en/hubungi-kami')->assertOk()->assertSee('PT. OCTA TIRTA TEST');
    }

    public function test_youtube_kosong_menyembunyikan_tombol_youtube(): void
    {
        Setting::set('youtube_url', '', 'kontak');

        $response = $this->get('/hubungi-kami')->assertOk();

        $response->assertDontSee('contact-icon youtube', false);
        $response->assertDontSee('Kunjungi Channel');
        $response->assertDontSee('youtube.com');
        $response->assertSee('contact-icon whatsapp', false);
        $response->assertSee('contact-icon email', false);
    }

    public function test_whatsapp_berbagai_format_di_database_menjadi_tautan_wa_me_62(): void
    {
        foreach (['0815-188-4883', '+62 815 188 4883', '628151884883'] as $nomor) {
            Setting::set('whatsapp_number', $nomor, 'kontak');

            $this->get('/hubungi-kami')
                ->assertOk()
                ->assertSee('https://wa.me/628151884883', false);
        }
    }

    public function test_audio_latar_dimuat_saat_aktif_dan_hilang_saat_dimatikan(): void
    {
        $this->get('/hubungi-kami')->assertOk()->assertSee('id="bg-music"', false);

        Setting::set('audio_enabled', false, 'media');

        $this->get('/hubungi-kami')->assertOk()->assertDontSee('id="bg-music"', false);
        $this->get('/')->assertOk()->assertDontSee('id="bg-music"', false);
    }

    public function test_halaman_kontak_404_bila_halaman_tidak_terbit(): void
    {
        Page::query()->where('key', 'contact')->update(['is_published' => false]);

        $this->get('/hubungi-kami')->assertNotFound();
        $this->get('/en/hubungi-kami')->assertNotFound();
    }

    public function test_hubungi_html_lama_dialihkan_301(): void
    {
        $this->get('/hubungi.html')->assertStatus(301)->assertRedirect(url('/hubungi-kami'));
    }
}
