<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\TeksWebsite;
use App\Models\Setting;
use App\Models\User;
use App\Support\Teks;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TeksWebsiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');

        $this->seed(DatabaseSeeder::class);

        $this->actingAs(User::factory()->superAdmin()->create());

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_halaman_teks_website_bisa_dibuka_admin(): void
    {
        $this->get('/admin/teks-website')
            ->assertOk()
            ->assertSee('Teks Website')
            ->assertSee('Footer')
            ->assertSee('Blog & Artikel');
    }

    public function test_default_teks_website_tersedia_walau_belum_diubah(): void
    {
        // Seeder menyimpan semua teks bawaan; nilai sama dengan DEFAULTS.
        foreach (Teks::DEFAULTS as $key => $nilai) {
            $this->assertSame($nilai, Teks::values($key), "Teks {$key} tidak sesuai bawaan.");
        }

        $this->get('/')->assertOk()->assertSee('Tautan Cepat')->assertSee('Hubungi Kami');
    }

    public function test_admin_bisa_mengubah_label_dan_langsung_tampil_di_website(): void
    {
        Livewire::test(TeksWebsite::class)
            ->fillForm([
                'footer_tautan_cepat' => ['id' => 'Menu Cepat', 'en' => 'Quick Menu'],
                'umum_bahasa' => ['id' => 'Basa:', 'en' => 'Lang:'],
                'blog_baca_selengkapnya' => ['id' => 'Selengkapnya', 'en' => 'Read more'],
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified('Teks website disimpan');

        $this->assertSame(
            ['id' => 'Menu Cepat', 'en' => 'Quick Menu'],
            Setting::query()->where('key', Teks::settingKey('footer.tautan_cepat'))->firstOrFail()->value,
        );
        $this->assertSame('teks', Setting::query()->where('key', Teks::settingKey('footer.tautan_cepat'))->firstOrFail()->group);

        $this->get('/')
            ->assertOk()
            ->assertSee('Menu Cepat')
            ->assertSee('Basa:')
            ->assertDontSee('Tautan Cepat');

        // Label "Baca selengkapnya" masih dipakai di kartu artikel terkait pada halaman detail.
        $this->get('/blog/artikel-pembahasan-holistik')
            ->assertOk()
            ->assertSee('Selengkapnya');
    }

    public function test_label_versi_inggris_dan_fallback_ke_indonesia(): void
    {
        Livewire::test(TeksWebsite::class)
            ->fillForm([
                'footer_tautan_cepat' => ['id' => 'Menu Cepat', 'en' => 'Quick Menu'],
                'footer_layanan' => ['id' => 'Layanan Kami', 'en' => ''], // kosong -> pakai Indonesia
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/en')
            ->assertOk()
            ->assertSee('Quick Menu')
            ->assertSee('Layanan Kami')
            ->assertDontSee('Menu Cepat');
    }

    public function test_teks_bawaan_tampil_bila_setting_belum_ada(): void
    {
        Setting::query()->where('key', Teks::settingKey('footer.kontak'))->delete();

        $this->assertSame('Hubungi Kami', Teks::get('footer.kontak'));

        $this->get('/')->assertOk()->assertSee('Hubungi Kami');

        // Versi Inggris juga memakai teks bawaan saat belum diubah.
        $this->get('/en/blog')->assertOk()->assertSee('BLOG & ARTICLES');
    }

    public function test_simpan_dan_lihat_website_menyimpan_lalu_membuka_beranda(): void
    {
        Livewire::test(TeksWebsite::class)
            ->assertSee('Simpan dan Lihat Website')
            ->fillForm(['footer_tautan_cepat' => ['id' => 'Menu Cepat', 'en' => 'Quick Menu']])
            ->call('saveAndView')
            ->assertHasNoFormErrors()
            ->assertRedirect(url('/'));

        $this->assertSame(
            ['id' => 'Menu Cepat', 'en' => 'Quick Menu'],
            Setting::query()->where('key', Teks::settingKey('footer.tautan_cepat'))->firstOrFail()->value,
        );
    }

    public function test_label_tombol_bahasa_bisa_diubah(): void
    {
        Livewire::test(TeksWebsite::class)
            ->fillForm([
                'umum_bahasa_kode_id' => ['id' => 'IND', 'en' => 'IND'],
                'umum_bahasa_nama_id' => ['id' => 'Bahasa Indonesia', 'en' => 'Bahasa Indonesia'],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/')
            ->assertOk()
            ->assertSee('IND')
            ->assertSee('Bahasa Indonesia');

        $this->get('/en')
            ->assertOk()
            ->assertSee('IND')
            ->assertSee('Bahasa Indonesia');
    }

    public function test_semua_kunci_teks_punya_label_admin(): void
    {
        foreach (array_keys(Teks::DEFAULTS) as $key) {
            $this->assertArrayHasKey($key, Teks::LABELS, "Label admin untuk teks {$key} belum ada.");
        }

        $total = collect(Teks::groups())->flatten()->count();
        $this->assertSame(count(Teks::DEFAULTS), $total);
    }
}
