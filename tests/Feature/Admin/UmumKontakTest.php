<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\UmumKontak;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\MenuItemSeeder;
use Database\Seeders\PageSeeder;
use Database\Seeders\SettingSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class UmumKontakTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');

        $this->actingAs(User::factory()->superAdmin()->create());

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->seed([SettingSeeder::class, PageSeeder::class, MenuItemSeeder::class]);
    }

    public function test_halaman_pengaturan_bisa_dibuka_dan_terisi_data_sekarang(): void
    {
        $this->get('/admin/pengaturan-umum')
            ->assertOk()
            ->assertSee('Umum & Kontak')
            ->assertSee('Nomor WhatsApp');

        Livewire::test(UmumKontak::class)
            ->assertSchemaStateSet([
                'company_name.id' => 'PT. OCTA TIRTA INVESTMENT',
                'email' => 'office@octa818.com',
                'phone_display' => '0815-188-4883',
                'whatsapp_number' => '628151884883',
                'youtube_url' => 'https://youtube.com',
                'audio_enabled' => true,
            ]);
    }

    public function test_menyimpan_kontak_mengubah_header_footer_dan_halaman_hubungi_kami(): void
    {
        Livewire::test(UmumKontak::class)
            ->fillForm([
                'company_name.id' => 'PT. OCTA TIRTA BARU',
                'company_name.en' => 'PT. OCTA TIRTA NEW',
                'header_tagline.id' => 'Rekayasa Air Baru',
                'header_tagline.en' => 'New Water Engineering',
                'footer_tagline.id' => 'Tagline footer baru',
                'email' => 'halo@octa.test',
                'phone_display' => '0812-3456-7890',
                'whatsapp_number' => '+62 815 199 9000',
                'youtube_url' => 'https://youtube.com/@octatirta',
                'address.id' => 'Alamat: Jl. Baru No. 1, Bandung.',
                'copyright_text.id' => '© 2025 PT. Octa Tirta Baru',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        // Nomor WhatsApp tersimpan ternormalisasi 62...
        $this->assertSame('628151999000', Setting::get('whatsapp_number'));

        // Header & footer di beranda memakai data baru.
        $beranda = $this->get('/')->assertOk();
        $beranda->assertSee('PT. OCTA TIRTA BARU');
        $beranda->assertSee('Rekayasa Air Baru');
        $beranda->assertSee('Tagline footer baru');
        $beranda->assertSee('Alamat: Jl. Baru No. 1, Bandung.');
        $beranda->assertSee('halo@octa.test');
        $beranda->assertSee('Tel:', false);
        $beranda->assertSee('0812-3456-7890');
        $beranda->assertSee('https://wa.me/628151999000', false);
        $beranda->assertSee('to=halo@octa.test', false);

        // Versi Inggris memakai teks Inggris.
        $this->get('/en')->assertOk()->assertSee('PT. OCTA TIRTA NEW')->assertSee('New Water Engineering');

        // Halaman Hubungi Kami memakai data yang sama.
        $kontak = $this->get('/hubungi-kami')->assertOk();
        $kontak->assertSee('halo@octa.test');
        $kontak->assertSee('Tel: 0812-3456-7890');
        $kontak->assertSee('https://wa.me/628151999000', false);
        $kontak->assertSee('https://youtube.com/@octatirta', false);
        $kontak->assertSee('to=halo@octa.test', false);
    }

    public function test_nomor_whatsapp_berbagai_format_selalu_disimpan_ke_62(): void
    {
        foreach (['0815-188-4883', '+62 815 188 4883', '628151884883', '0815 188 4883'] as $ketikan) {
            Livewire::test(UmumKontak::class)
                ->fillForm(['whatsapp_number' => $ketikan])
                ->call('save')
                ->assertHasNoFormErrors();

            $this->assertSame('628151884883', Setting::get('whatsapp_number'), "Gagal menormalkan: {$ketikan}");
        }
    }

    public function test_nomor_whatsapp_tidak_valid_ditolak(): void
    {
        Livewire::test(UmumKontak::class)
            ->fillForm(['whatsapp_number' => '0812'])
            ->call('save')
            ->assertHasFormErrors(['whatsapp_number']);

        $this->assertSame('628151884883', Setting::get('whatsapp_number'));
    }

    public function test_email_tidak_valid_dan_nama_kosong_ditolak(): void
    {
        Livewire::test(UmumKontak::class)
            ->fillForm(['email' => 'bukan-email', 'company_name.id' => ''])
            ->call('save')
            ->assertHasFormErrors(['email', 'company_name.id']);
    }

    public function test_youtube_kosong_menyembunyikan_tombol_di_hubungi_kami(): void
    {
        $this->get('/hubungi-kami')->assertOk()->assertSee('contact-icon youtube', false);

        Livewire::test(UmumKontak::class)
            ->fillForm(['youtube_url' => ''])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('', Setting::get('youtube_url'));

        $this->get('/hubungi-kami')
            ->assertOk()
            ->assertDontSee('contact-icon youtube', false)
            ->assertDontSee('Kunjungi Channel')
            ->assertDontSee('youtube.com')
            ->assertSee('contact-icon whatsapp', false)
            ->assertSee('contact-icon email', false);
    }

    public function test_audio_bisa_diunggah_dengan_nama_acak_dan_dimatikan(): void
    {
        Livewire::test(UmumKontak::class)
            ->set('data.audio_path', [])
            ->fillForm(['audio_path' => UploadedFile::fake()->create('musik-latar.mp3', 500, 'audio/mpeg')])
            ->call('save')
            ->assertHasNoFormErrors();

        $path = Setting::get('audio_path');

        $this->assertMatchesRegularExpression('#^audio/[A-Za-z0-9]{40}\.mp3$#', $path);
        Storage::disk('uploads')->assertExists($path);

        $this->get('/')->assertOk()->assertSee('id="bg-music"', false)->assertSee('/uploads/'.$path, false);

        // Matikan sakelar audio: tag <audio> tidak dimuat sama sekali.
        Livewire::test(UmumKontak::class)
            ->fillForm(['audio_enabled' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/')->assertOk()->assertDontSee('id="bg-music"', false);
        $this->get('/hubungi-kami')->assertOk()->assertDontSee('id="bg-music"', false);
    }

    public function test_audio_lebih_dari_10mb_atau_bukan_audio_ditolak(): void
    {
        Livewire::test(UmumKontak::class)
            ->fillForm(['audio_path' => UploadedFile::fake()->create('besar.mp3', 10241, 'audio/mpeg')])
            ->call('save')
            ->assertHasFormErrors(['audio_path']);

        Livewire::test(UmumKontak::class)
            ->fillForm(['audio_path' => UploadedFile::fake()->create('foto.png', 100, 'image/png')])
            ->call('save')
            ->assertHasFormErrors(['audio_path']);

        Livewire::test(UmumKontak::class)
            ->fillForm(['audio_path' => UploadedFile::fake()->create('jahat.php', 10, 'application/x-php')])
            ->call('save')
            ->assertHasFormErrors(['audio_path']);

        // Audio lama tidak tersentuh.
        $this->assertStringEndsWith('.mpeg', Setting::get('audio_path'));
    }

    public function test_format_audio_mp3_m4a_mpeg_diterima(): void
    {
        foreach ([
            ['lagu.mp3', 'audio/mpeg', 'mp3'],
            ['lagu.m4a', 'audio/mp4', 'm4a'],
            // .mpeg ber-MIME audio/mpeg disimpan dengan ekstensi .mp3 oleh Livewire.
            ['lagu.mpeg', 'audio/mpeg', 'mp3|mpeg'],
        ] as [$nama, $mime, $ekstensi]) {
            Livewire::test(UmumKontak::class)
                ->set('data.audio_path', [])
                ->fillForm(['audio_path' => UploadedFile::fake()->create($nama, 200, $mime)])
                ->call('save')
                ->assertHasNoFormErrors();

            $path = Setting::get('audio_path');

            $this->assertMatchesRegularExpression('#^audio/[A-Za-z0-9]{40}\.('.$ekstensi.')$#', $path, "Gagal: {$nama}");
            Storage::disk('uploads')->assertExists($path);
        }
    }

    public function test_logo_dan_favicon_berkas_baru_nama_acak_dan_svg_ditolak(): void
    {
        Livewire::test(UmumKontak::class)
            ->set('data.logo_path', [])
            ->set('data.favicon_path', [])
            ->fillForm([
                'logo_path' => UploadedFile::fake()->image('logo.png', 240, 72),
                'favicon_path' => UploadedFile::fake()->image('ikon.png', 64, 64),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertMatchesRegularExpression('#^umum/[A-Za-z0-9]{40}\.png$#', Setting::get('logo_path'));
        $this->assertMatchesRegularExpression('#^umum/[A-Za-z0-9]{40}\.png$#', Setting::get('favicon_path'));
        Storage::disk('uploads')->assertExists(Setting::get('logo_path'));

        $this->get('/')->assertOk()->assertSee('/uploads/'.Setting::get('logo_path'), false);

        Livewire::test(UmumKontak::class)
            ->set('data.logo_path', [])
            ->fillForm(['logo_path' => UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml')])
            ->call('save')
            ->assertHasFormErrors(['logo_path']);
    }

    public function test_simpan_dan_lihat_website_menyimpan_lalu_membuka_beranda(): void
    {
        Livewire::test(UmumKontak::class)
            ->assertSee('Simpan dan Lihat Website')
            ->fillForm(['email' => 'baru@octa.test'])
            ->call('saveAndView')
            ->assertHasNoFormErrors()
            ->assertRedirect(url('/'));

        $this->assertSame('baru@octa.test', Setting::get('email'));
    }

    public function test_mengosongkan_berkas_tidak_menghapus_berkas_sekarang(): void
    {
        $audioAwal = Setting::get('audio_path');
        $logoAwal = Setting::get('logo_path');

        Livewire::test(UmumKontak::class)
            ->fillForm(['audio_path' => null, 'logo_path' => null])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($audioAwal, Setting::get('audio_path'));
        $this->assertSame($logoAwal, Setting::get('logo_path'));
    }
}
