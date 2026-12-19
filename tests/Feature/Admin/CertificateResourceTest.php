<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Certificates\Pages\CreateCertificate;
use App\Filament\Resources\Certificates\Pages\ListCertificates;
use App\Filament\Support\ImageUpload;
use App\Models\Certificate;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Person;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CertificateResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');

        $this->actingAs(User::factory()->superAdmin()->create());

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $home = Page::factory()->create(['key' => 'home', 'slug' => 'beranda']);
        PageSection::factory()->create(['page_id' => $home->id, 'type' => 'certified_people']);
    }

    private function sertifikat(string $kategori, string $gambar, int $sort, ?string $judul = 'SERTIFIKAT KOMPETENSI'): Certificate
    {
        return Certificate::factory()->create([
            'title' => ['id' => $judul, 'en' => 'COMPETENCY CERTIFICATE'],
            'category' => $kategori,
            'image_path' => $gambar,
            'sort_order' => $sort,
        ]);
    }

    public function test_halaman_daftar_sertifikat_bisa_dibuka(): void
    {
        $pemilik = Person::factory()->create(['name' => 'Ir. Wisnu Salman']);
        Certificate::factory()->create([
            'title' => ['id' => 'SERTIFIKAT KOMPETENSI', 'en' => 'COMPETENCY CERTIFICATE'],
            'category' => 'PPPA',
            'person_id' => $pemilik->id,
        ]);

        $this->get('/admin/sertifikat')
            ->assertOk()
            ->assertSee('SERTIFIKAT KOMPETENSI')
            ->assertSee('PPPA')
            ->assertSee('Ir. Wisnu Salman');
    }

    public function test_admin_bisa_menambah_sertifikat_baru_dan_masuk_urutan_terakhir(): void
    {
        $this->sertifikat('PPPA', 'legacy/card-1.jpeg', 1);
        $this->sertifikat('PPPA', 'legacy/card-2.jpeg', 2);
        $this->sertifikat('AMDAL', 'legacy/card-3.jpeg', 3);
        $this->sertifikat('AMDAL', 'legacy/card-4.jpeg', 4);

        $pemilik = Person::factory()->create(['name' => 'Muhammad Khaliq Mantiri']);

        Livewire::test(CreateCertificate::class)
            ->fillForm([
                'title.id' => 'SERTIFIKAT PENGOLAHAN AIR',
                'title.en' => 'WATER TREATMENT CERTIFICATE',
                'category' => 'WTP',
                'image_path' => UploadedFile::fake()->image('sertifikat.png', 1200, 800),
                'person_id' => $pemilik->id,
                'is_visible' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $baru = Certificate::query()->where('category', 'WTP')->firstOrFail();

        $this->assertSame('SERTIFIKAT PENGOLAHAN AIR', $baru->title['id']);
        $this->assertSame('WATER TREATMENT CERTIFICATE', $baru->title['en']);
        $this->assertSame($pemilik->id, $baru->person_id);
        $this->assertSame(5, $baru->sort_order);
        $this->assertMatchesRegularExpression('#^certificates/[A-Za-z0-9]{40}\.png$#', $baru->image_path);
        Storage::disk('uploads')->assertExists($baru->image_path);

        // Langsung tampil di Beranda lewat lightbox.
        $this->get('/')
            ->assertOk()
            ->assertSee('SERTIFIKAT PENGOLAHAN AIR')
            ->assertSee('WTP')
            ->assertSee('openModal(', false);
    }

    public function test_judul_kategori_dan_gambar_wajib_diisi(): void
    {
        Livewire::test(CreateCertificate::class)
            ->fillForm([
                'title.id' => '',
                'category' => '',
                'image_path' => null,
            ])
            ->call('create')
            ->assertHasFormErrors([
                'title.id' => 'required',
                'category' => 'required',
                'image_path' => 'required',
            ]);

        $this->assertDatabaseCount('certificates', 0);
    }

    public function test_gambar_berformat_salah_dan_lebih_dari_batas_ditolak(): void
    {
        $svg = UploadedFile::fake()->createWithContent(
            'sertifikat.svg',
            '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"></svg>',
        );

        Livewire::test(CreateCertificate::class)
            ->fillForm([
                'title.id' => 'Sertifikat SVG',
                'category' => 'PPPA',
                'image_path' => $svg,
            ])
            ->call('create')
            ->assertHasFormErrors(['image_path']);

        $besar = UploadedFile::fake()->image('besar.png', 800, 600)->size(ImageUpload::maxKb() + 512);

        Livewire::test(CreateCertificate::class)
            ->fillForm([
                'title.id' => 'Sertifikat Besar',
                'category' => 'PPPA',
                'image_path' => $besar,
            ])
            ->call('create')
            ->assertHasFormErrors(['image_path']);

        $this->assertDatabaseCount('certificates', 0);
    }

    /**
     * Urutan file gambar sertifikat sesuai tampil di Beranda.
     *
     * @return array<int, string>
     */
    private function urutanGambar(string $html): array
    {
        preg_match_all('#/uploads/legacy/([a-z0-9-]+\.jpeg)#', $html, $cocok);

        return array_values(array_unique($cocok[1]));
    }

    public function test_urutan_sertifikat_berubah_di_beranda(): void
    {
        $this->sertifikat('PPPA', 'legacy/pppa-1.jpeg', 1, 'SERTIFIKAT PPPA');
        $this->sertifikat('PPPA', 'legacy/pppa-2.jpeg', 2, 'SERTIFIKAT PPPA');
        $this->sertifikat('AMDAL', 'legacy/amdal-1.jpeg', 3, 'SERTIFIKAT AMDAL');
        $this->sertifikat('AMDAL', 'legacy/amdal-2.jpeg', 4, 'SERTIFIKAT AMDAL');

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSeeInOrderHalaman(['SERTIFIKAT PPPA', 'SERTIFIKAT AMDAL'], $html);
        $this->assertSame(['pppa-1.jpeg', 'pppa-2.jpeg', 'amdal-1.jpeg', 'amdal-2.jpeg'], $this->urutanGambar($html));

        // Geser: AMDAL jadi paling atas.
        $ids = Certificate::query()->ordered()->pluck('id')->all();

        Livewire::test(ListCertificates::class)
            ->call('reorderTable', [$ids[2], $ids[3], $ids[0], $ids[1]]);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSeeInOrderHalaman(['SERTIFIKAT AMDAL', 'SERTIFIKAT PPPA'], $html);
        $this->assertSame(['amdal-1.jpeg', 'amdal-2.jpeg', 'pppa-1.jpeg', 'pppa-2.jpeg'], $this->urutanGambar($html));

        // Tombol Naik menukar posisi di dalam kategori yang sama.
        Livewire::test(ListCertificates::class)->callTableAction('naik', $ids[1]);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSame(['amdal-1.jpeg', 'amdal-2.jpeg', 'pppa-2.jpeg', 'pppa-1.jpeg'], $this->urutanGambar($html));
    }

    /**
     * @param  array<int, string>  $teks
     */
    private function assertSeeInOrderHalaman(array $teks, string $html): void
    {
        $posisi = -1;

        foreach ($teks as $t) {
            $ditemukan = strpos($html, e($t), $posisi + 1);
            $this->assertNotFalse($ditemukan, "Teks [{$t}] tidak ditemukan sesuai urutan.");
            $posisi = $ditemukan;
        }
    }

    public function test_kategori_dengan_lebih_dari_dua_sertifikat_jadi_beberapa_kartu(): void
    {
        $this->sertifikat('PPPA', 'legacy/p1.jpeg', 1);
        $this->sertifikat('PPPA', 'legacy/p2.jpeg', 2);
        $this->sertifikat('PPPA', 'legacy/p3.jpeg', 3);

        $html = $this->get('/')->assertOk()->getContent();

        // Dua kartu PPPA: kartu pertama 2 gambar (ganda), kartu kedua 1 gambar.
        $this->assertSame(2, substr_count($html, '<!-- CARD sertifikat PPPA -->'));
        $this->assertSame(2, substr_count($html, 'class="card-premium'));
        $this->assertSame(1, substr_count($html, 'class="card-img-double"'));
        $this->assertSame(['p1.jpeg', 'p2.jpeg', 'p3.jpeg'], $this->urutanGambar($html));
    }

    public function test_lightbox_lama_tetap_jalan(): void
    {
        $this->sertifikat('PPPA', 'legacy/pppa-1.jpeg', 1);
        $this->sertifikat('PPPA', 'legacy/pppa-2.jpeg', 2);

        $html = $this->get('/')->assertOk()->getContent();
        $terurai = html_entity_decode($html, ENT_QUOTES);

        // Kartu membuka modal dengan dua gambar.
        $this->assertMatchesRegularExpression(
            "#openModal\('[^']*legacy/pppa-1\.jpeg','[^']*legacy/pppa-2\.jpeg'\)#",
            $terurai
        );
        // Modal dan tombol Gambar 1 / Gambar 2 masih ada.
        $this->assertStringContainsString('id="imageModal"', $html);
        $this->assertStringContainsString('id="modalImage1"', $html);
        $this->assertStringContainsString('id="modalImage2"', $html);
        $this->assertStringContainsString('id="btn-img1"', $html);
        $this->assertStringContainsString('id="btn-img2"', $html);
        // Skrip pendukung lightbox (openModal, showImg) ikut dimuat.
        $this->assertStringContainsString('function openModal', $html);
        $this->assertStringContainsString('function showImg', $html);
    }

    public function test_sertifikat_tersembunyi_tidak_tampil_di_beranda(): void
    {
        $sertifikat = $this->sertifikat('PPPA', 'legacy/pppa-1.jpeg', 1);

        $this->get('/')->assertOk()->assertSee('legacy/pppa-1.jpeg');

        Livewire::test(ListCertificates::class)
            ->call('updateTableColumnState', 'is_visible', (string) $sertifikat->getKey(), false);

        $this->get('/')->assertOk()->assertDontSee('legacy/pppa-1.jpeg');
    }

    public function test_hapus_masuk_sampah_lalu_bisa_dipulihkan(): void
    {
        $sertifikat = $this->sertifikat('PPPA', 'legacy/pppa-1.jpeg', 1);

        Livewire::test(ListCertificates::class)
            ->mountTableAction('delete', $sertifikat)
            ->assertMountedActionModalSee('SERTIFIKAT KOMPETENSI (PPPA)')
            ->callMountedTableAction();

        $this->assertSoftDeleted($sertifikat);
        $this->get('/')->assertOk()->assertDontSee('legacy/pppa-1.jpeg');

        Livewire::test(ListCertificates::class)
            ->filterTable('trashed', false)
            ->assertCanSeeTableRecords([$sertifikat])
            ->callTableAction('restore', $sertifikat);

        $this->assertNotSoftDeleted($sertifikat);
        $this->get('/')->assertOk()->assertSee('legacy/pppa-1.jpeg');
    }
}
