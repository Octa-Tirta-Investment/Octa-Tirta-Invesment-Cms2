<?php

namespace Tests\Feature;

use App\Models\Service;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicServicesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');

        $this->seed(DatabaseSeeder::class);
    }

    public function test_halaman_layanan_menampilkan_lima_layanan_lama(): void
    {
        $this->get('/layanan')
            ->assertOk()
            ->assertSee('Layanan Kami')
            ->assertSee('Solusi Rekayasa Air &amp; Limbah Berbasis Teknologi Berkelanjutan.', false)
            ->assertSeeInOrder([
                'Instalasi WTP, STP, WWTP',
                'Sistem IPAL Industri',
                'Maintenance &amp; Service',
                'Peralatan Reverse Osmosis',
                'Perizinan',
            ], false)
            ->assertSee('Kami Juga Dapat Memprovide Perizinan yang berlaku di indonesia')
            ->assertSee('Izin Penggunaan Air payau (sungai/Tanah) untuk kebutuhan Industrial (boiler)')
            ->assertSee('Izin penggunaan air laut untuk Kebutuhan Industrial (boiler)')
            ->assertSee('Persetujuan Teknis /Surat Kelayakan Operasional IPAL/Waste Water treatment Plant')
            ->assertSee('md:col-span-2', false)
            ->assertSee('list-decimal', false)
            ->assertSee('<svg', false);
    }

    public function test_halaman_layanan_versi_inggris(): void
    {
        $this->get('/en/layanan')
            ->assertOk()
            ->assertSee('Our Services')
            ->assertSee('WTP, STP, WWTP Installation')
            ->assertSee('Industrial WWTP System')
            ->assertSee('Licensing')
            ->assertSee('License for Brackish/River/Groundwater Use for Industrial Boiler')
            ->assertDontSee('Instalasi WTP, STP, WWTP');
    }

    public function test_layanan_tersembunyi_tidak_tampil_dan_tampil_di_footer_mengikuti_sakelar(): void
    {
        // Bawaan: 4 layanan di footer, Perizinan tidak.
        $this->get('/')->assertOk()->assertSeeInOrder([
            'Instalasi WTP, STP, WWTP',
            'Sistem IPAL Industri',
            'Maintenance &amp; Service',
            'Peralatan Reverse Osmosis',
        ], false)->assertDontSee('Perizinan');

        $perizinan = Service::query()->where('slug', 'perizinan')->firstOrFail();
        $perizinan->update(['show_in_footer' => true]);

        $this->get('/')->assertOk()->assertSee('Perizinan');

        // Disembunyikan: hilang dari halaman Layanan dan footer walau sakelar footer menyala.
        $perizinan->update(['is_visible' => false]);
        $this->get('/layanan')->assertOk()->assertDontSee('Perizinan');
        $this->get('/')->assertOk()->assertDontSee('Perizinan');
    }

    public function test_gambar_layanan_menggantikan_ikon_bila_diunggah(): void
    {
        $service = Service::query()->where('slug', 'maintenance-service')->firstOrFail();
        $this->get('/layanan')->assertOk()->assertDontSee('/uploads/services/uji.png', false);

        $service->update(['image_path' => 'services/uji.png']);

        $this->get('/layanan')
            ->assertOk()
            ->assertSee('/uploads/services/uji.png', false)
            ->assertSee('alt="Maintenance &amp; Service"', false);
    }

    public function test_urutan_layanan_dari_database(): void
    {
        Service::query()->where('slug', 'perizinan')->update(['sort_order' => 1]);
        Service::query()->where('slug', 'instalasi-wtp-stp-wwtp')->update(['sort_order' => 5]);

        $this->get('/layanan')
            ->assertOk()
            ->assertSeeInOrder(['Perizinan', 'Sistem IPAL Industri', 'Instalasi WTP, STP, WWTP'], false);
    }

    public function test_meta_halaman_layanan(): void
    {
        $this->get('/layanan')
            ->assertOk()
            ->assertSee('<title>Layanan • PT. Octa Tirta Investment</title>', false)
            ->assertSee('<link rel="canonical" href="'.url('/layanan').'">', false);

        $this->get('/en/layanan')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.url('/en/layanan').'">', false);
    }

    public function test_pesan_kosong_saat_belum_ada_layanan(): void
    {
        Service::query()->forceDelete();

        $this->get('/layanan')->assertOk()->assertSee('Belum ada layanan yang ditampilkan.');
        $this->get('/en/layanan')->assertOk()->assertSee('No services to display yet.');
    }
}
