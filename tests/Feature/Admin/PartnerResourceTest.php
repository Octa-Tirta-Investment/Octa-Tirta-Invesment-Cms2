<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Partners\Pages\CreatePartner;
use App\Filament\Resources\Partners\Pages\EditPartner;
use App\Filament\Resources\Partners\Pages\ListPartners;
use App\Filament\Support\ImageUpload;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Partner;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PartnerResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');

        $this->actingAs(User::factory()->superAdmin()->create());

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        // Beranda cukup punya halaman + bagian mitra; seeder media berat tidak dipakai di sini.
        $page = Page::factory()->create(['key' => 'home', 'slug' => 'beranda']);
        PageSection::factory()->create([
            'page_id' => $page->id,
            'type' => 'partners',
            'heading' => ['id' => 'Mitra Kami', 'en' => 'Our Partners'],
            'body' => ['id' => 'Perusahaan yang Bekerja Sama', 'en' => 'Companies We Work With'],
        ]);
    }

    public function test_halaman_daftar_mitra_bisa_dibuka_admin(): void
    {
        Partner::factory()->create(['name' => 'Kementerian ESDM']);

        $this->get('/admin/mitra')
            ->assertOk()
            ->assertSee('Mitra')
            ->assertSee('Kementerian ESDM');
    }

    public function test_admin_bisa_menambah_mitra_dan_masuk_urutan_terakhir(): void
    {
        Partner::factory()->create(['name' => 'Mitra A', 'sort_order' => 5]);
        Partner::factory()->create(['name' => 'Mitra B', 'sort_order' => 9]);

        Livewire::test(CreatePartner::class)
            ->fillForm([
                'name' => 'Mitra Baru',
                'logo_path' => UploadedFile::fake()->image('logo.png', 400, 200),
                'website_url' => 'https://contoh.com',
                'is_visible' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $partner = Partner::query()->where('name', 'Mitra Baru')->firstOrFail();

        // Masuk urutan terakhir (nilai terbesar sebelumnya 9).
        $this->assertSame(10, $partner->sort_order);
        $this->assertSame('https://contoh.com', $partner->website_url);
        $this->assertTrue($partner->is_visible);

        // Nama file acak di folder partners (bukan nama asli "logo.png").
        $this->assertMatchesRegularExpression('#^partners/[A-Za-z0-9]{40}\.png$#', $partner->logo_path);
        Storage::disk('uploads')->assertExists($partner->logo_path);

        // Perubahan langsung terlihat di Beranda.
        $this->get('/')
            ->assertOk()
            ->assertSee('Mitra Baru')
            ->assertSee('uploads/'.$partner->logo_path, false);
    }

    public function test_nama_dan_logo_wajib_diisi(): void
    {
        Livewire::test(CreatePartner::class)
            ->fillForm([
                'name' => '',
                'logo_path' => null,
            ])
            ->call('create')
            ->assertHasFormErrors(['name' => 'required', 'logo_path' => 'required']);

        $this->assertDatabaseCount('partners', 0);
    }

    public function test_logo_lebih_dari_batas_ditolak(): void
    {
        Livewire::test(CreatePartner::class)
            ->fillForm([
                'name' => 'Logo Kegedean',
                'logo_path' => UploadedFile::fake()->image('besar.png', 400, 200)->size(ImageUpload::maxKb() + 512),
            ])
            ->call('create')
            ->assertHasFormErrors(['logo_path']);

        $this->assertDatabaseMissing('partners', ['name' => 'Logo Kegedean']);
    }

    public function test_file_selain_jpg_png_webp_ditolak(): void
    {
        $svg = UploadedFile::fake()->createWithContent(
            'logo.svg',
            '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"></svg>'
        );

        Livewire::test(CreatePartner::class)
            ->fillForm(['name' => 'Mitra SVG', 'logo_path' => $svg])
            ->call('create')
            ->assertHasFormErrors(['logo_path']);

        $php = UploadedFile::fake()->createWithContent('logo.php', '<?php echo "hai";');

        Livewire::test(CreatePartner::class)
            ->fillForm(['name' => 'Mitra PHP', 'logo_path' => $php])
            ->call('create')
            ->assertHasFormErrors(['logo_path']);

        $this->assertDatabaseMissing('partners', ['name' => 'Mitra SVG']);
        $this->assertDatabaseMissing('partners', ['name' => 'Mitra PHP']);
    }

    public function test_url_yang_tidak_valid_ditolak(): void
    {
        Livewire::test(CreatePartner::class)
            ->fillForm([
                'name' => 'Mitra URL Salah',
                'logo_path' => UploadedFile::fake()->image('logo.png', 400, 200),
                'website_url' => 'bukan-url',
            ])
            ->call('create')
            ->assertHasFormErrors(['website_url' => 'url']);

        $this->assertDatabaseMissing('partners', ['name' => 'Mitra URL Salah']);
    }

    public function test_admin_bisa_mengubah_nama_mitra_lewat_halaman_edit(): void
    {
        // Logo contoh harus ada di disk supaya form Edit menampilkan logo lama.
        Storage::disk('uploads')->put(
            'legacy/contoh-mitra.png',
            UploadedFile::fake()->image('contoh.png', 20, 20)->get(),
        );

        $partner = Partner::factory()->create(['name' => 'Nama Lama', 'sort_order' => 1]);

        Livewire::test(EditPartner::class, ['record' => $partner->getRouteKey()])
            ->fillForm(['name' => 'Nama Baru'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Nama Baru', $partner->fresh()->name);
        $this->assertSame($partner->logo_path, $partner->fresh()->logo_path);

        $this->get('/')->assertOk()->assertSee('Nama Baru');
    }

    public function test_mitra_baru_dengan_keterangan_ikut_terkirim_ke_data_website(): void
    {
        Livewire::test(CreatePartner::class)
            ->fillForm([
                'name' => 'Mitra Baru',
                'logo_path' => UploadedFile::fake()->image('logo.png', 400, 200),
                'caption' => [
                    'id' => "Baris satu\nBaris dua",
                    'en' => "First line\nSecond line",
                ],
                'is_visible' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $indonesia = collect($this->getJson('/api/public/partners?lang=id')->json('data'))->keyBy('name');
        $this->assertSame("Baris satu\nBaris dua", $indonesia['Mitra Baru']['caption']);

        $inggris = collect($this->getJson('/api/public/partners?lang=en')->json('data'))->keyBy('name');
        $this->assertSame("First line\nSecond line", $inggris['Mitra Baru']['caption']);
    }

    public function test_keterangan_di_samping_logo_tampil_bertingkat_di_beranda(): void
    {
        Storage::disk('uploads')->put(
            'legacy/contoh-mitra.png',
            UploadedFile::fake()->image('contoh.png', 20, 20)->get(),
        );

        $partner = Partner::factory()->create(['name' => 'BAIS', 'sort_order' => 1]);

        Livewire::test(EditPartner::class, ['record' => $partner->getRouteKey()])
            ->fillForm([
                'caption' => [
                    'id' => "Badan\nIntelijen\nStrategis",
                    'en' => "State\nIntelligence\nAgency",
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame("Badan\nIntelijen\nStrategis", $partner->fresh()->caption['id']);

        // Tampil tiga baris di samping logo, seperti index.html lama.
        $this->get('/')->assertOk()
            ->assertSee('Badan<br />', false)
            ->assertSee('Intelijen<br />', false)
            ->assertSee('Strategis', false);

        // Versi Inggris memakai terjemahannya.
        $this->get('/en')->assertOk()->assertSee('Intelligence<br />', false);
    }

    public function test_toggle_tampil_menyembunyikan_mitra_dari_beranda(): void
    {
        $partner = Partner::factory()->create(['name' => 'Mitra Toggle', 'is_visible' => true]);

        $this->get('/')->assertOk()->assertSee('Mitra Toggle');

        Livewire::test(ListPartners::class)
            ->call('updateTableColumnState', 'is_visible', (string) $partner->getKey(), false);

        $this->assertFalse($partner->fresh()->is_visible);
        $this->get('/')->assertOk()->assertDontSee('Mitra Toggle');

        // Ditampilkan lagi.
        Livewire::test(ListPartners::class)
            ->call('updateTableColumnState', 'is_visible', (string) $partner->getKey(), true);

        $this->assertTrue($partner->fresh()->is_visible);
        $this->get('/')->assertOk()->assertSee('Mitra Toggle');
    }

    public function test_tombol_naik_dan_turun_mengubah_urutan_di_beranda(): void
    {
        $a = Partner::factory()->create(['name' => 'Mitra A', 'sort_order' => 1]);
        $b = Partner::factory()->create(['name' => 'Mitra B', 'sort_order' => 2]);
        $c = Partner::factory()->create(['name' => 'Mitra C', 'sort_order' => 3]);

        // Mitra paling atas: tombol Naik dimatikan, Turun aktif.
        Livewire::test(ListPartners::class)
            ->assertTableActionDisabled('naik', $a)
            ->assertTableActionEnabled('turun', $a)
            ->assertTableActionDisabled('turun', $c)
            ->assertTableActionEnabled('naik', $c);

        Livewire::test(ListPartners::class)->callTableAction('turun', $a);

        $this->assertSame([1, 2, 3], [
            $b->fresh()->sort_order,
            $a->fresh()->sort_order,
            $c->fresh()->sort_order,
        ]);
        $this->get('/')->assertOk()->assertSeeInOrder(['Mitra B', 'Mitra A', 'Mitra C']);

        Livewire::test(ListPartners::class)->callTableAction('naik', $c->fresh());

        $this->assertSame([1, 2, 3], [
            $b->fresh()->sort_order,
            $c->fresh()->sort_order,
            $a->fresh()->sort_order,
        ]);
        $this->get('/')->assertOk()->assertSeeInOrder(['Mitra B', 'Mitra C', 'Mitra A']);
    }

    public function test_urutkan_drag_and_drop_menyimpan_urutan_baru(): void
    {
        $a = Partner::factory()->create(['name' => 'Mitra A', 'sort_order' => 1]);
        $b = Partner::factory()->create(['name' => 'Mitra B', 'sort_order' => 2]);
        $c = Partner::factory()->create(['name' => 'Mitra C', 'sort_order' => 3]);

        Livewire::test(ListPartners::class)
            ->call('reorderTable', [$c->getKey(), $a->getKey(), $b->getKey()]);

        $this->assertSame(1, $c->fresh()->sort_order);
        $this->assertSame(2, $a->fresh()->sort_order);
        $this->assertSame(3, $b->fresh()->sort_order);

        $this->get('/')->assertOk()->assertSeeInOrder(['Mitra C', 'Mitra A', 'Mitra B']);
    }

    public function test_hapus_dengan_konfirmasi_masuk_sampah_lalu_bisa_dipulihkan(): void
    {
        $partner = Partner::factory()->create(['name' => 'Mitra Hapus', 'sort_order' => 1]);

        $this->get('/')->assertOk()->assertSee('Mitra Hapus');

        // Aksi hapus meminta konfirmasi (modal) dulu; data belum terhapus sebelum dikonfirmasi.
        $component = Livewire::test(ListPartners::class)
            ->mountTableAction('delete', $partner)
            ->assertMountedActionModalSee('Hapus Mitra Hapus');

        $this->assertNotSoftDeleted($partner);

        $component->callMountedTableAction();

        $this->assertSoftDeleted($partner);
        $this->get('/')->assertOk()->assertDontSee('Mitra Hapus');

        // Filter "Sampah" → hanya data terhapus → muncul lagi → pulihkan.
        Livewire::test(ListPartners::class)
            ->filterTable('trashed', false)
            ->assertCanSeeTableRecords([$partner])
            ->callTableAction('restore', $partner);

        $this->assertNotSoftDeleted($partner);
        $this->get('/')->assertOk()->assertSee('Mitra Hapus');
    }

    public function test_beranda_tetap_rapi_untuk_1_12_dan_30_logo(): void
    {
        Partner::query()->forceDelete();

        // 1 logo: ditengahkan lewat kelas tambahan.
        Partner::factory()->create(['name' => 'Mitra Tunggal', 'sort_order' => 0]);
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'class="mitra-item'));
        $this->assertStringContainsString('mitra-container mitra-container-single', $html);

        // 12 logo: tanpa kelas tambahan (sama seperti desain lama).
        Partner::factory()->count(11)->create();
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSame(12, substr_count($html, 'class="mitra-item'));
        $this->assertStringContainsString('class="mitra-container"', $html);
        $this->assertStringNotContainsString('class="mitra-container mitra-container-single"', $html);

        // 30 logo: semua tetap ter-render berurutan.
        Partner::factory()->count(18)->create();
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSame(30, substr_count($html, 'class="mitra-item'));
        $this->assertStringContainsString('class="mitra-container"', $html);
        $this->assertStringNotContainsString('class="mitra-container mitra-container-single"', $html);
    }
}
