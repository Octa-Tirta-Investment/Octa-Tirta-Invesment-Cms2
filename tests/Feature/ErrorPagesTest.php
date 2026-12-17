<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Support\Teks;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');

        $this->seed(DatabaseSeeder::class);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_halaman_404_memakai_tampilan_publik_dan_label_teks_website(): void
    {
        $this->get('/tidak-ada')
            ->assertNotFound()
            ->assertSee('404')
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('Halaman yang Anda cari tidak ada atau sudah dipindahkan.')
            ->assertSee('Kembali ke Beranda')
            ->assertSee('href="'.url('/').'"', false)
            ->assertSee('PT. OCTA TIRTA INVESTMENT')
            ->assertSee('noindex, nofollow', false);
    }

    public function test_label_halaman_galat_bisa_diubah_di_teks_website(): void
    {
        Setting::set(Teks::settingKey('galat.404_judul'), [
            'id' => 'Waduh, tidak ketemu',
            'en' => 'Oops, not found',
        ], 'teks');

        $this->get('/tidak-ada')
            ->assertNotFound()
            ->assertSee('Waduh, tidak ketemu');
    }

    public function test_halaman_galat_versi_inggris(): void
    {
        app()->setLocale('en');

        $this->get('/tidak-ada')
            ->assertNotFound()
            ->assertSee('Page not found')
            ->assertSee('Back to Home');
    }

    public function test_halaman_403_memakai_label_akses_ditolak(): void
    {
        $editor = User::factory()->create();

        $this->actingAs($editor)
            ->get('/admin/pengguna')
            ->assertForbidden()
            ->assertSee('403')
            ->assertSee('Akses ditolak')
            ->assertSee('Anda tidak punya izin untuk membuka halaman ini.');
    }
}
