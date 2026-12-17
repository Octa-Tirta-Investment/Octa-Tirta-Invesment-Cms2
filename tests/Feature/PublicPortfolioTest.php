<?php

namespace Tests\Feature;

use App\Models\Portfolio;
use App\Models\PortfolioImage;
use App\Models\Setting;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicPortfolioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');

        $this->seed(DatabaseSeeder::class);
    }

    protected function swro(): Portfolio
    {
        return Portfolio::query()->where('slug', 'instalasi-swro')->firstOrFail();
    }

    /**
     * Proyek uji dengan semua jenis blok terisi (untuk render publik).
     */
    protected function proyekUji(string $slug = 'proyek-uji', array $atribut = []): Portfolio
    {
        return Portfolio::factory()->create(array_merge([
            'slug' => $slug,
            'title' => ['id' => 'Proyek Uji', 'en' => 'Test Project'],
            'category' => ['id' => 'MESIN', 'en' => 'MACHINE'],
            'summary' => ['id' => 'Ringkasan proyek uji.', 'en' => 'Test project summary.'],
            'client' => 'PT Contoh',
            'location' => 'Bandung',
            'capacity' => '50 m3/jam',
            'year' => 2026,
            'cover_path' => 'portfolios/sampul-uji.png',
            'status' => Portfolio::STATUS_PUBLISHED,
            'blocks' => [
                [
                    'type' => 'rich_text',
                    'heading' => ['id' => 'Pembuka', 'en' => 'Opening'],
                    'body' => ['id' => 'Paragraf pembuka proyek.', 'en' => 'Opening paragraph of the project.'],
                ],
                [
                    'type' => 'bullet_list',
                    'heading' => ['id' => 'Keunggulan', 'en' => 'Advantages'],
                    'items' => [
                        ['id' => 'Poin A', 'en' => 'Point A'],
                        ['id' => 'Poin B', 'en' => 'Point B'],
                    ],
                ],
                ['type' => 'image', 'media' => 'portfolios/mesin-uji.png'],
                [
                    'type' => 'process_steps',
                    'heading' => ['id' => 'Proses', 'en' => 'Process'],
                    'items' => [
                        ['id' => 'Langkah 1', 'en' => 'Step 1'],
                        ['id' => 'Langkah 2', 'en' => 'Step 2'],
                    ],
                    'note' => ['id' => 'Catatan proses', 'en' => 'Process note'],
                ],
                [
                    'type' => 'comparison_table',
                    'heading' => ['id' => 'Tabel Uji', 'en' => 'Test Table'],
                    'aspect_label' => ['id' => 'Aspek', 'en' => 'Aspect'],
                    'columns' => ['Kolom A', 'Kolom B'],
                    'groups' => [
                        [
                            'title' => ['id' => 'Grup 1', 'en' => 'Group 1'],
                            'rows' => [
                                [
                                    'label' => ['id' => 'Baris 1', 'en' => 'Row 1'],
                                    'values' => [
                                        ['id' => 'Nilai A1', 'en' => 'Value A1'],
                                        ['id' => 'Nilai B1', 'en' => 'Value B1'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ], $atribut));
    }

    public function test_halaman_portofolio_menampilkan_proyek_swro_utuh(): void
    {
        $swro = $this->swro();

        $this->get('/portofolio')
            ->assertOk()
            ->assertSee('PROYEK KAMI')
            ->assertSee('PORTOFOLIO')
            ->assertSee('/uploads/'.$swro->cover_path, false)
            ->assertSee('MESIN')
            ->assertSee('Instalasi SWRO')
            ->assertSee('Instalasi Sea Water Reverse Osmosis (SWRO) Menghilangkan Pengotor Kimia Terlarut')
            ->assertSee('Prinsip Kerja')
            ->assertSee('Keuntungan Instalasi SWRO')
            ->assertSee('Kontrol yang dapat diprogram dan mudah digunakan')
            ->assertSee('Berbagai model standar yang hemat biaya')
            ->assertSee('list-decimal', false)
            ->assertSee('Seawater Intake (Pengambilan Air Laut)')
            ->assertSee('Mixed Bed Ion Exchanger')
            ->assertSee('Disinfection - UV Light untuk desinfeksi non-kimia')
            ->assertSee('Untuk Air Payau (sungai/Air Tanah), proses sama dengan sistem RO menggunakan BWRO')
            ->assertSee('Perbandingan Teknologi SWRO vs BWRO')
            ->assertSee('Aspek Teknologi')
            ->assertSee('<th>SWRO</th>', false)
            ->assertSee('<th>BWRO</th>', false)
            ->assertSee('1. Teknologi Membran')
            ->assertSee('Sea Water Membranes')
            ->assertSee('Brackish Water Membranes')
            ->assertSee('Hingga 450 psi')
            ->assertSee('Mencegah fouling')
            ->assertSee('href="'.url('/portofolio/instalasi-swro').'"', false);
    }

    public function test_halaman_portofolio_versi_inggris(): void
    {
        $this->get('/en/portofolio')
            ->assertOk()
            ->assertSee('OUR PROJECTS')
            ->assertSee('PORTFOLIO')
            ->assertSee('MACHINE')
            ->assertSee('SWRO Installation')
            ->assertSee('Working Principle')
            ->assertSee('SWRO Installation Benefits')
            ->assertSee('Programmable and easy-to-use control')
            ->assertSee('Process')
            ->assertSee('Seawater Intake')
            ->assertSee('Mixed Bed Ion Exchanger')
            ->assertSee('Disinfection - UV Light for non-chemical disinfection')
            ->assertSee('For Brackish Water (river/Ground Water), same process with RO system using BWRO')
            ->assertSee('SWRO vs BWRO Technology Comparison')
            ->assertSee('Technology Aspect')
            ->assertSee('1. Membrane Technology')
            ->assertSee('Membrane Type')
            ->assertSee('Brackish Water Membranes')
            ->assertSee('Pressure Tolerance')
            ->assertDontSee('Perbandingan Teknologi SWRO vs BWRO')
            ->assertDontSee('Keuntungan Instalasi SWRO');
    }

    public function test_urutan_blok_dan_galeri_swro_sesuai_halaman_lama(): void
    {
        $swro = $this->swro();
        $paths = $swro->images()->pluck('image_path')->map(fn ($p) => '/uploads/'.$p)->all();

        $this->get('/portofolio')->assertOk()->assertSeeInOrder([
            'Instalasi SWRO',
            'Prinsip Kerja',
            'Keuntungan Instalasi SWRO',
            'list-decimal',
            $paths[0],
            $paths[3],
            'Perbandingan Teknologi SWRO vs BWRO',
            '</table>',
        ], false);

        // Gambar WWTP berada di antara galeri dan tabel perbandingan.
        $html = $this->get('/portofolio')->getContent();
        $posGaleri = strpos((string) $html, $paths[0]);
        $posWwtp = strpos((string) $html, '/uploads/legacy/waste-water-treatment-plant');
        $posTabel = strpos((string) $html, 'Perbandingan Teknologi SWRO vs BWRO');

        $this->assertNotFalse($posGaleri);
        $this->assertNotFalse($posWwtp);
        $this->assertNotFalse($posTabel);
        $this->assertTrue($posGaleri < $posWwtp && $posWwtp < $posTabel);
    }

    public function test_halaman_detail_portofolio_dan_meta_seo(): void
    {
        $swro = $this->swro();

        $this->get('/portofolio/instalasi-swro')
            ->assertOk()
            ->assertSee('<title>Instalasi SWRO • '.Setting::text('company_name').'</title>', false)
            ->assertSee('<link rel="canonical" href="'.url('/portofolio/instalasi-swro').'">', false)
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertSee('<meta property="og:image" content="'.url('/uploads/'.$swro->cover_path).'">', false)
            ->assertSee('MESIN')
            ->assertSee('Instalasi SWRO')
            ->assertSee('Prinsip Kerja')
            ->assertSee('Perbandingan Teknologi SWRO vs BWRO')
            ->assertSee('Kembali ke Portofolio');

        $this->get('/en/portofolio/instalasi-swro')
            ->assertOk()
            ->assertSee('<title>SWRO Installation • '.Setting::text('company_name').'</title>', false)
            ->assertSee('<link rel="canonical" href="'.url('/en/portofolio/instalasi-swro').'">', false)
            ->assertSee('Back to Portfolio')
            ->assertSee('Working Principle');
    }

    public function test_proyek_draf_terhapus_dan_slug_tidak_dikenal_404(): void
    {
        $draf = $this->proyekUji('proyek-draf', ['status' => Portfolio::STATUS_DRAFT]);

        $this->get('/portofolio')->assertOk()->assertDontSee('Proyek Uji');
        $this->get('/portofolio/proyek-draf')->assertNotFound();

        $terbit = $this->proyekUji('proyek-sampah');
        $terbit->delete();

        $this->get('/portofolio')->assertOk()->assertDontSee('Proyek Uji');
        $this->get('/portofolio/proyek-sampah')->assertNotFound();

        $this->get('/portofolio/tidak-ada')->assertNotFound();
        $this->assertNotNull($draf->fresh());
    }

    public function test_proyek_baru_dengan_semua_blok_tampil_di_daftar_dan_detail(): void
    {
        $proyek = $this->proyekUji();
        $proyek->images()->create(['image_path' => 'portfolios/galeri-a.png', 'caption' => ['id' => 'Galeri A', 'en' => 'Gallery A'], 'sort_order' => 1]);
        $proyek->images()->create(['image_path' => 'portfolios/galeri-b.png', 'caption' => ['id' => 'Galeri B', 'en' => 'Gallery B'], 'sort_order' => 2]);

        foreach (['/portofolio', '/portofolio/proyek-uji'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('Proyek Uji')
                ->assertSee('MESIN')
                ->assertSee('Ringkasan proyek uji.')
                ->assertSee('Pembuka')
                ->assertSee('Paragraf pembuka proyek.')
                ->assertSee('Keunggulan')
                ->assertSee('Poin A')
                ->assertSee('Poin B')
                ->assertSee('/uploads/portfolios/sampul-uji.png', false)
                ->assertSee('/uploads/portfolios/mesin-uji.png', false)
                ->assertSee('Proses')
                ->assertSee('Langkah 2')
                ->assertSee('Catatan proses')
                ->assertSee('/uploads/portfolios/galeri-a.png', false)
                ->assertSee('/uploads/portfolios/galeri-b.png', false)
                ->assertSee('alt="Galeri A"', false)
                ->assertSee('Tabel Uji')
                ->assertSee('Kolom A')
                ->assertSee('Baris 1')
                ->assertSee('Nilai B1')
                ->assertSee('href="'.url('/portofolio/proyek-uji').'"', false);

            // Galeri tampil setelah kartu proses, sebelum tabel perbandingan.
            $html = $this->get($url)->getContent();
            $posProses = strpos((string) $html, 'Langkah 2');
            $posGaleri = strpos((string) $html, '/uploads/portfolios/galeri-a.png');
            $posTabel = strpos((string) $html, 'Tabel Uji');
            $this->assertTrue($posProses < $posGaleri && $posGaleri < $posTabel);
        }

        $this->get('/en/portofolio/proyek-uji')
            ->assertOk()
            ->assertSee('Test Project')
            ->assertSee('Opening paragraph of the project.')
            ->assertSee('Advantages')
            ->assertSee('Point B')
            ->assertSee('Step 2')
            ->assertSee('Process note')
            ->assertSee('Gallery A')
            ->assertSee('Test Table')
            ->assertSee('Group 1')
            ->assertSee('Row 1')
            ->assertSee('Value B1');
    }

    public function test_detail_menampilkan_info_proyek_hanya_jika_diisi(): void
    {
        $proyek = $this->proyekUji('proyek-info');

        $this->get('/portofolio/proyek-info')
            ->assertOk()
            ->assertSee('Klien:')
            ->assertSee('PT Contoh')
            ->assertSee('Lokasi:')
            ->assertSee('Bandung')
            ->assertSee('Kapasitas:')
            ->assertSee('50 m3/jam')
            ->assertSee('Tahun:')
            ->assertSee('2026');

        $proyek->update(['client' => null, 'location' => null, 'capacity' => null, 'year' => null]);

        $this->get('/portofolio/proyek-info')
            ->assertOk()
            ->assertDontSee('Klien:')
            ->assertDontSee('Lokasi:')
            ->assertDontSee('Kapasitas:')
            ->assertDontSee('Tahun:');
    }

    public function test_urutan_proyek_dan_urutan_galeri_mengikuti_pengaturan(): void
    {
        $kedua = $this->proyekUji('proyek-kedua', ['title' => ['id' => 'Proyek Kedua', 'en' => 'Second Project']]);
        $swro = $this->swro();

        $this->get('/portofolio')
            ->assertOk()
            ->assertSeeInOrder(['Instalasi SWRO', 'Proyek Kedua']);

        $kedua->update(['sort_order' => 0]);
        $this->get('/portofolio')
            ->assertOk()
            ->assertSeeInOrder(['Proyek Kedua', 'Instalasi SWRO']);

        $gambar = $swro->images()->orderBy('sort_order')->get();
        PortfolioImage::query()->whereKey($gambar[0]->id)->update(['sort_order' => 99]);

        $paths = $swro->images()->orderBy('sort_order')->orderBy('id')->pluck('image_path')->map(fn ($p) => '/uploads/'.$p)->all();
        $this->get('/portofolio')->assertOk()->assertSeeInOrder([$paths[0], $paths[1], $paths[2], $paths[3]]);
    }

    public function test_pesan_kosong_saat_belum_ada_proyek_terbit(): void
    {
        Portfolio::query()->forceDelete();

        $this->get('/portofolio')->assertOk()->assertSee('Belum ada proyek yang ditampilkan.');
        $this->get('/en/portofolio')->assertOk()->assertSee('No projects to display yet.');
    }
}
