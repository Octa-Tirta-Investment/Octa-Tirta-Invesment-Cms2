<?php

namespace Tests\Feature;

use App\Filament\Pages\UmumKontak;
use App\Models\Setting;
use App\Models\User;
use App\Support\Contacts;
use Database\Seeders\MenuItemSeeder;
use Database\Seeders\PageSeeder;
use Database\Seeders\SettingSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Tahap C: Google Maps dan media sosial dikelola dari admin "Umum & Kontak",
 * divalidasi, whitelist embed, ikon hanya tampil bila diisi, dan bisa
 * disembunyikan tanpa menghapus data.
 */
class GoogleMapsSocialTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');

        $this->seed([SettingSeeder::class, PageSeeder::class, MenuItemSeeder::class]);
    }

    public function test_admin_bisa_menyimpan_media_sosial_dan_google_maps_lalu_tampil(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(UmumKontak::class)
            ->fillForm([
                'instagram_url' => 'https://www.instagram.com/octatirta',
                'facebook_url' => 'https://www.facebook.com/octatirta',
                'linkedin_url' => 'https://www.linkedin.com/company/octatirta',
                'tiktok_url' => 'https://www.tiktok.com/@octatirta',
                'maps_url' => 'https://maps.app.goo.gl/abc123',
                'maps_embed_url' => 'https://www.google.com/maps/embed?pb=abc123',
                'maps_enabled' => true,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('https://www.instagram.com/octatirta', Setting::get('instagram_url'));
        $this->assertSame('https://maps.app.goo.gl/abc123', Setting::get('maps_url'));
        $this->assertSame('https://www.google.com/maps/embed?pb=abc123', Setting::get('maps_embed_url'));
        $this->assertTrue(Setting::enabled('maps_enabled'));

        // Footer beranda menampilkan ikon media sosial yang terisi.
        $beranda = $this->get('/')->assertOk();
        $beranda->assertSee('href="https://www.instagram.com/octatirta"', false);
        $beranda->assertSee('href="https://www.facebook.com/octatirta"', false);
        $beranda->assertSee('href="https://www.linkedin.com/company/octatirta"', false);
        $beranda->assertSee('href="https://www.tiktok.com/@octatirta"', false);
        $beranda->assertSee('href="https://youtube.com"', false);
        $beranda->assertSee('href="https://wa.me/628151884883"', false);
        $beranda->assertSee('title="Instagram"', false);
        $beranda->assertSee('title="WhatsApp"', false);

        // Halaman Hubungi Kami menampilkan peta dan tombol buka lokasi.
        $kontak = $this->get('/hubungi-kami')->assertOk();
        $kontak->assertSee('<iframe src="https://www.google.com/maps/embed?pb=abc123"', false);
        $kontak->assertSee('Peta Lokasi');
        $kontak->assertSee('Buka Lokasi di Google Maps');
        $kontak->assertSee('href="https://maps.app.goo.gl/abc123"', false);
        $kontak->assertSee('Lokasi Kami');

        // Halaman Hubungi Kami versi Inggris memakai label Inggris.
        $this->get('/en/hubungi-kami')
            ->assertOk()
            ->assertSee('Open Location in Google Maps')
            ->assertSee('Our Location');

        // Cek juga halaman kontak setelah data diubah admin benar-benar dirender ulang.
        Setting::set('instagram_url', 'https://www.instagram.com/akun-baru', 'kontak');
        $this->get('/')->assertOk()->assertSee('https://www.instagram.com/akun-baru', false);
    }

    public function test_media_sosial_kosong_menyembunyikan_ikon_dan_bukan_link(): void
    {
        Setting::set('instagram_url', '', 'kontak');
        Setting::set('facebook_url', '', 'kontak');
        Setting::set('linkedin_url', '', 'kontak');
        Setting::set('tiktok_url', '', 'kontak');
        Setting::set('youtube_url', '', 'kontak');
        Setting::set('whatsapp_number', '', 'kontak');

        $response = $this->get('/')->assertOk();

        $response->assertDontSee('class="footer-social-link"', false);
        $response->assertDontSee('aria-label="Media sosial"', false);
        $response->assertDontSee('title="Instagram"', false);
        $response->assertDontSee('title="WhatsApp"', false);
        $response->assertDontSee('wa.me', false);
    }

    public function test_maps_disembunyikan_saat_toggle_mati_tanpa_menghapus_data(): void
    {
        Setting::set('maps_enabled', false, 'kontak');
        Setting::set('maps_url', 'https://maps.app.goo.gl/abc123', 'kontak');
        Setting::set('maps_embed_url', 'https://www.google.com/maps/embed?pb=abc123', 'kontak');

        $response = $this->get('/hubungi-kami')->assertOk();

        $response->assertDontSee('maps/embed', false);
        $response->assertDontSee('Buka Lokasi di Google Maps');
        // Data tetap tersimpan.
        $this->assertSame('https://maps.app.goo.gl/abc123', Setting::get('maps_url'));
        $this->assertSame('https://www.google.com/maps/embed?pb=abc123', Setting::get('maps_embed_url'));
    }

    public function test_maps_hanya_tombol_lokasi_tanpa_embed_tetap_bisa_tampil(): void
    {
        Setting::set('maps_enabled', true, 'kontak');
        Setting::set('maps_url', 'https://www.google.com/maps/place/Octa+Tirta', 'kontak');
        Setting::set('maps_embed_url', '', 'kontak');

        $response = $this->get('/hubungi-kami')->assertOk();

        $response->assertSee('Buka Lokasi di Google Maps');
        $response->assertSee('href="https://www.google.com/maps/place/Octa+Tirta"', false);
        $response->assertDontSee('<iframe', false);
    }

    public function test_url_tidak_valid_dan_iframe_mentah_ditolak_form_admin(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(UmumKontak::class)
            ->fillForm([
                'instagram_url' => 'javascript:alert(1)',
                'facebook_url' => 'bukan url',
                'linkedin_url' => 'ftp://linkedin.com/company/x',
                'tiktok_url' => 'https://www.tiktok.com/@ok',
                'maps_url' => 'https://example.com/maps/place/x',
                'maps_embed_url' => '<iframe src="https://www.google.com/maps/embed?pb=abc"></iframe>',
            ])
            ->call('save')
            ->assertHasFormErrors(['instagram_url', 'facebook_url', 'linkedin_url', 'maps_url', 'maps_embed_url'])
            ->assertHasNoFormErrors(['tiktok_url']);

        // Validasi gagal membatalkan seluruh penyimpanan: data lama tidak berubah.
        $this->assertEmpty(Setting::get('instagram_url'));
        $this->assertEmpty(Setting::get('facebook_url'));
        $this->assertEmpty(Setting::get('linkedin_url'));
        $this->assertEmpty(Setting::get('tiktok_url'));
        $this->assertEmpty(Setting::get('maps_url'));
        $this->assertEmpty(Setting::get('maps_embed_url'));

        // Domain embed di luar whitelist Google Maps juga ditolak.
        Livewire::test(UmumKontak::class)
            ->fillForm(['maps_embed_url' => 'https://evil.example/maps/embed?pb=abc'])
            ->call('save')
            ->assertHasFormErrors(['maps_embed_url']);

        Livewire::test(UmumKontak::class)
            ->fillForm(['maps_embed_url' => 'http://www.google.com/maps/embed?pb=abc'])
            ->call('save')
            ->assertHasFormErrors(['maps_embed_url']);

        Livewire::test(UmumKontak::class)
            ->fillForm(['maps_embed_url' => 'https://www.google.com/maps/place/abc'])
            ->call('save')
            ->assertHasFormErrors(['maps_embed_url']);
    }

    public function test_data_berbahaya_di_database_tidak_pernah_dirender(): void
    {
        Setting::set('maps_enabled', true, 'kontak');
        Setting::set('maps_embed_url', '<iframe src="https://evil.example"></iframe>', 'kontak');
        Setting::set('maps_url', 'javascript:alert(1)', 'kontak');
        Setting::set('instagram_url', 'javascript:alert(1)', 'kontak');
        Setting::set('facebook_url', 'https://www.facebook.com/<script>alert(1)</script>', 'kontak');

        $response = $this->get('/hubungi-kami')->assertOk();

        $response->assertDontSee('<iframe src="https://evil.example"', false);
        $response->assertDontSee('javascript:alert(1)', false);
        $response->assertDontSee('Buka Lokasi di Google Maps');
        $response->assertDontSee('<script>alert(1)</script>', false);
        $this->assertNull(Contacts::googleMapsEmbedUrl('https://evil.example/maps/embed?pb=x'));
    }

    public function test_helper_validasi_contacts(): void
    {
        $this->assertSame('https://maps.app.goo.gl/abc', Contacts::googleMapsUrl('https://maps.app.goo.gl/abc'));
        $this->assertSame('https://www.google.com/maps/place/x', Contacts::googleMapsUrl('https://www.google.com/maps/place/x'));
        $this->assertNull(Contacts::googleMapsUrl('https://contoh.com/maps'));
        $this->assertNull(Contacts::googleMapsUrl('javascript:alert(1)'));
        $this->assertNull(Contacts::googleMapsUrl('https://maps.app.goo.gl.evil.com/abc'));

        $this->assertSame('https://www.google.com/maps/embed?pb=x', Contacts::googleMapsEmbedUrl('https://www.google.com/maps/embed?pb=x'));
        $this->assertSame('https://maps.google.com/maps/embed?pb=x', Contacts::googleMapsEmbedUrl('https://maps.google.com/maps/embed?pb=x'));
        $this->assertNull(Contacts::googleMapsEmbedUrl('http://www.google.com/maps/embed?pb=x'));
        $this->assertNull(Contacts::googleMapsEmbedUrl('https://evil.example/maps/embed?pb=x'));
        $this->assertNull(Contacts::googleMapsEmbedUrl('<iframe src="https://www.google.com/maps/embed?pb=x"></iframe>'));
        $this->assertNull(Contacts::googleMapsEmbedUrl('https://www.google.com/maps/place/x'));
        $this->assertNull(Contacts::validHttpUrl('javascript:alert(1)'));
        $this->assertNull(Contacts::validHttpUrl('data:text/html,hai'));
        $this->assertSame('https://contoh.test/a', Contacts::validHttpUrl(' https://contoh.test/a '));
    }
}
