<?php

namespace Tests\Feature\Admin;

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

    public function test_dashboard_super_admin_menampilkan_ringkasan_dan_log_terbaru(): void
    {
        $admin = User::factory()->superAdmin()->create(['name' => 'Admin Dashboard']);
        $this->actingAs($admin);

        Partner::factory()->count(7)->create();
        Person::factory()->count(4)->create();
        Post::factory()->published()->count(3)->create();
        Post::factory()->create(['status' => Post::STATUS_DRAFT]);

        $terakhir = Post::factory()->create([
            'title' => ['id' => 'Judul Log Terbaru', 'en' => 'Latest Log Title'],
            'status' => Post::STATUS_DRAFT,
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
            ->assertSee('Perubahan terbaru')
            ->assertSee('Ubah isi website')
            ->assertSee('<strong class="dash-value">7</strong>', false)
            ->assertSee('<strong class="dash-value">4</strong>', false)
            ->assertSee('<strong class="dash-value">3</strong>', false)
            ->assertSee('Judul Log Terbaru')
            ->assertSee('Admin Dashboard')
            ->assertSee('Lihat semua')
            ->assertSee('href="'.url('/admin/log').'"', false);
    }

    public function test_dashboard_editor_tanpa_tautan_log_dan_tanpa_menu_super_admin(): void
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
            ->assertSee('Ubah isi website')
            ->assertDontSee('Perubahan terbaru')
            ->assertDontSee('Ubah kontak')
            ->assertDontSee('href="'.url('/admin/log').'"', false)
            ->assertDontSee('/admin/pengguna', false)
            ->assertDontSee('/admin/pengaturan-umum', false)
            ->assertDontSee('/admin/teks-website', false);
    }
}
