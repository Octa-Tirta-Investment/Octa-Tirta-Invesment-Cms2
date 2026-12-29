<?php

namespace Tests\Feature;

use App\Filament\Pages\UmumKontak;
use App\Models\Setting;
use App\Models\User;
use App\Support\Media;
use Database\Seeders\MenuItemSeeder;
use Database\Seeders\PageSeeder;
use Database\Seeders\SettingSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Tahap C: memastikan perubahan admin langsung terbaca di landing page setelah
 * refresh, tanpa redeploy dan tanpa membersihkan cache manual — termasuk saat
 * memakai cache store production (database) dan config yang sudah di-cache.
 */
class CacheInvalidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');

        $this->seed([SettingSeeder::class, PageSeeder::class, MenuItemSeeder::class]);
    }

    public function test_perubahan_admin_langsung_tampil_di_landing_page_setelah_refresh(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        // Permintaan pertama mengisi cache pengaturan di container.
        $this->get('/')->assertOk();

        Livewire::test(UmumKontak::class)
            ->fillForm([
                'company_name.id' => 'PT. OCTA TIRTA UJI CACHE',
                'company_name.en' => 'PT. OCTA TIRTA UJI CACHE',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('PT. OCTA TIRTA UJI CACHE', Setting::text('company_name', 'id'));

        // No redeploy, no cache clearing: the landing page shows the new name right away.
        $this->get('/')->assertOk()->assertSee('PT. OCTA TIRTA UJI CACHE');

        // Second change in the same session must also be picked up immediately.
        Livewire::test(UmumKontak::class)
            ->fillForm([
                'company_name.id' => 'PT. OCTA TIRTA UBAH LAGI',
                'company_name.en' => 'PT. OCTA TIRTA UBAH LAGI',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/')
            ->assertOk()
            ->assertSee('PT. OCTA TIRTA UBAH LAGI')
            ->assertDontSee('PT. OCTA TIRTA UJI CACHE');
    }

    public function test_cache_pengaturan_dibersihkan_setelah_penyimpanan(): void
    {
        // Cache pengaturan per-request sudah terisi.
        Setting::allValues();

        Setting::set('company_name', ['id' => 'Nama Baru', 'en' => 'New Name'], 'umum');
        $this->assertSame('Nama Baru', Setting::text('company_name', 'id'));

        Setting::set('company_name', ['id' => 'Nama Terbaru', 'en' => 'Newest Name'], 'umum');
        $this->assertSame('Nama Terbaru', Setting::text('company_name', 'id'));

        // Penghapusan lewat model (cara panel admin menghapus data) juga
        // membersihkan cache, jadi nilai lama tidak tertinggal di halaman.
        Setting::query()->where('key', 'company_name')->firstOrFail()->delete();
        $this->assertNotSame('Nama Terbaru', Setting::text('company_name', 'id'));
    }

    public function test_perubahan_admin_tetap_terbaca_dengan_cache_store_database(): void
    {
        // Simulasikan production: cache disimpan di tabel cache (bukan array).
        config([
            'cache.default' => 'database',
            'database.redis.client' => 'phpredis',
        ]);

        $this->assertSame('database', config('cache.default'));
        $this->assertTrue(DB::connection()->getSchemaBuilder()->hasTable('cache'), 'Tabel cache harus tersedia di database.');

        Setting::set('company_name', ['id' => 'Nama Cache Database', 'en' => 'DB Cache Name'], 'umum');
        $this->get('/')->assertOk()->assertSee('Nama Cache Database');

        Setting::set('company_name', ['id' => 'Nama Cache Database Dua', 'en' => 'DB Cache Name Two'], 'umum');
        $this->get('/')->assertOk()->assertSee('Nama Cache Database Dua');
    }

    public function test_url_media_berubah_saat_gambar_diganti_agar_tidak_tertahan_cache_browser(): void
    {
        Storage::disk('uploads')->put('umum/logo-lama.png', 'a');
        Storage::disk('uploads')->put('umum/logo-baru.png', 'b');

        $lama = Media::url('umum/logo-lama.png');
        $baru = Media::url('umum/logo-baru.png');

        $this->assertNotNull($lama);
        $this->assertNotNull($baru);
        $this->assertNotSame($lama, $baru, 'Nama berkas acak membuat URL berubah sehingga cache browser tidak menahan gambar lama.');

        // Media yang berkasnya hilang tidak pernah menahan URL lama (jatuh ke pengganti).
        $this->assertSame(Media::placeholderUrl(), Media::urlOrPlaceholder('umum/logo-hilang.png'));
    }
}
