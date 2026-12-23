<?php

namespace Tests\Feature\Admin;

use App\Models\Page;
use App\Models\Partner;
use App\Models\Person;
use App\Models\Post;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_dashboard_super_admin_menampilkan_ringkasan_dan_daftar_menunggu_terbit(): void
    {
        $admin = User::factory()->superAdmin()->create(['name' => 'Admin Dashboard']);
        $this->actingAs($admin);

        Partner::factory()->count(7)->create();
        Person::factory()->count(4)->create();
        Post::factory()->published()->count(3)->create();
        $draf = Post::factory()->create([
            'title' => ['id' => 'Draf Menunggu Terbit', 'en' => 'Draft Waiting'],
            'status' => Post::STATUS_DRAFT,
        ]);
        $halaman = Page::factory()->create([
            'title' => ['id' => 'Halaman Belum Terbit', 'en' => 'Hidden Page'],
            'is_published' => false,
        ]);

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Dasbor')
            ->assertSee('Selamat')
            ->assertSee('Lihat website')
            ->assertSee('Tulis artikel')
            ->assertSee('Tambah mitra')
            ->assertSee('Tambah orang')
            ->assertSee('Ubah kontak')
            ->assertSee('Mitra')
            ->assertSee('Data orang')
            ->assertSee('Tulisan terbit')
            ->assertSee('Menunggu terbit')
            ->assertSee('Ubah isi website')
            ->assertSee('<strong class="dash-value">7</strong>', false)
            ->assertSee('<strong class="dash-value">4</strong>', false)
            ->assertSee('<strong class="dash-value">3</strong>', false)
            ->assertSee('Draf Menunggu Terbit')
            ->assertSee('Halaman Belum Terbit')
            ->assertSee('/admin/artikel/'.$draf->id.'/edit', false)
            ->assertSee('/admin/halaman/'.$halaman->id.'/edit', false)
            // Riwayat perubahan tidak lagi tampil di dasbor; ada di menu Log Aktivitas.
            ->assertDontSee('Perubahan terbaru')
            ->assertDontSee('Lihat semua')
            ->assertDontSee('id="octa-welcome"', false);
    }

    public function test_dasbor_menampilkan_animasi_sambutan_setelah_login(): void
    {
        $admin = User::factory()->superAdmin()->create(['name' => 'Admin Sambutan']);

        $this->actingAs($admin)
            ->withSession(['octa_welcome' => true])
            ->get('/admin')
            ->assertOk()
            ->assertSee('id="octa-welcome"', false)
            ->assertSee('Login Berhasil')
            ->assertSee('Selamat Datang, Admin Sambutan!')
            ->assertSee('octa-dash--welcome', false);
    }

    public function test_dashboard_editor_tampil_tanpa_menu_super_admin(): void
    {
        $editor = User::factory()->create(['name' => 'Editor Dashboard']);
        $this->actingAs($editor);

        Partner::factory()->count(2)->create();
        Person::factory()->count(1)->create();

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Mitra')
            ->assertSee('Data orang')
            ->assertSee('Tulis artikel')
            ->assertSee('Tambah mitra')
            ->assertSee('Tambah orang')
            ->assertSee('Menunggu terbit')
            ->assertSee('Ubah isi website')
            ->assertDontSee('Perubahan terbaru')
            ->assertDontSee('Ubah kontak')
            ->assertDontSee('href="'.url('/admin/log').'"', false)
            ->assertDontSee('/admin/pengguna', false)
            ->assertDontSee('/admin/pengaturan-umum', false)
            ->assertDontSee('/admin/teks-website', false);
    }

    public function test_dashboard_menunggu_terbit_kosong_menampilkan_pesan(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin);

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Menunggu terbit')
            ->assertSee('Tidak ada yang menunggu. Semua tulisan sudah terbit.');
    }
}
