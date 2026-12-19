<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Services\Pages\CreateService;
use App\Filament\Resources\Services\Pages\EditService;
use App\Filament\Resources\Services\Pages\ListServices;
use App\Filament\Support\ImageUpload;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\PageSeeder;
use Database\Seeders\ServiceSeeder;
use Database\Seeders\SettingSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ServiceResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');

        $this->actingAs(User::factory()->superAdmin()->create());

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->seed([SettingSeeder::class, PageSeeder::class, ServiceSeeder::class]);
    }

    public function test_daftar_layanan_bisa_dibuka_admin(): void
    {
        $this->get('/admin/layanan')
            ->assertOk()
            ->assertSee('Layanan')
            ->assertSee('Instalasi WTP, STP, WWTP')
            ->assertSee('Perizinan');

        $perizinan = Service::query()->where('slug', 'perizinan')->firstOrFail();

        Livewire::test(ListServices::class)
            ->assertTableColumnStateSet('features', '3', $perizinan);
    }

    public function test_admin_bisa_menambah_layanan_dengan_poin_fitur_dan_gambar(): void
    {
        Livewire::test(CreateService::class)
            ->fillForm([
                'title' => ['id' => 'Desalinasi Air Laut', 'en' => 'Seawater Desalination'],
                'slug_auto' => true,
                'summary' => ['id' => 'Sistem desalinasi untuk kebutuhan industri.', 'en' => 'Desalination system for industrial needs.'],
                'features' => [
                    ['id' => 'Kapasitas besar', 'en' => 'Large capacity'],
                    ['id' => 'Hemat energi', 'en' => 'Energy efficient'],
                ],
                'image_path' => UploadedFile::fake()->image('desalinasi.png', 1200, 675),
                'is_visible' => true,
                'show_in_footer' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $service = Service::query()->where('title->id', 'Desalinasi Air Laut')->firstOrFail();

        $this->assertSame('desalinasi-air-laut', $service->slug);
        $this->assertSame(6, $service->sort_order);
        $this->assertSame('Sistem desalinasi untuk kebutuhan industri.', $service->t('summary', 'id'));
        $this->assertSame('Desalination system for industrial needs.', $service->t('summary', 'en'));
        $this->assertCount(2, $service->features);
        $this->assertSame('Kapasitas besar', $service->features[0]['id']);
        $this->assertSame('Energy efficient', $service->features[1]['en']);
        $this->assertMatchesRegularExpression('#^services/[A-Za-z0-9]{40}\.png$#', $service->image_path);
        Storage::disk('uploads')->assertExists($service->image_path);
        $this->assertTrue($service->is_visible);
        $this->assertTrue($service->show_in_footer);

        $this->get('/layanan')
            ->assertOk()
            ->assertSee('Desalinasi Air Laut')
            ->assertSee('Sistem desalinasi untuk kebutuhan industri.')
            ->assertSee('Kapasitas besar')
            ->assertSee('Hemat energi')
            ->assertSee('/uploads/'.$service->image_path, false);

        $this->get('/')
            ->assertOk()
            ->assertSee('Desalinasi Air Laut');
    }

    public function test_judul_dan_deskripsi_wajib_diisi(): void
    {
        Livewire::test(CreateService::class)
            ->fillForm([
                'title' => ['id' => '', 'en' => 'Only English'],
                'summary' => ['id' => '', 'en' => 'Only English summary'],
            ])
            ->call('create')
            ->assertHasFormErrors(['title.id', 'summary.id']);

        $this->assertDatabaseCount('services', 5);
    }

    public function test_slug_otomatis_dibuat_unik(): void
    {
        foreach (['Layanan Uji', 'Layanan Uji'] as $judul) {
            Livewire::test(CreateService::class)
                ->fillForm([
                    'title' => ['id' => $judul, 'en' => $judul],
                    'slug_auto' => true,
                    'summary' => ['id' => 'Deskripsi '.$judul, 'en' => 'Description'],
                ])
                ->call('create')
                ->assertHasNoFormErrors();
        }

        $slug = Service::query()->whereIn('slug', ['layanan-uji', 'layanan-uji-2'])->pluck('slug')->sort()->values()->all();

        $this->assertSame(['layanan-uji', 'layanan-uji-2'], $slug);
    }

    public function test_gambar_lebih_dari_batas_dan_selain_jpg_png_webp_ditolak(): void
    {
        Livewire::test(CreateService::class)
            ->fillForm([
                'title' => ['id' => 'Gambar Kegedean'],
                'summary' => ['id' => 'Deskripsi'],
                'image_path' => UploadedFile::fake()->image('besar.png', 1200, 675)->size(ImageUpload::maxKb() + 512),
            ])
            ->call('create')
            ->assertHasFormErrors(['image_path']);

        $svg = UploadedFile::fake()->createWithContent(
            'layanan.svg',
            '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"></svg>'
        );

        Livewire::test(CreateService::class)
            ->fillForm([
                'title' => ['id' => 'Layanan SVG'],
                'summary' => ['id' => 'Deskripsi'],
                'image_path' => $svg,
            ])
            ->call('create')
            ->assertHasFormErrors(['image_path']);

        $php = UploadedFile::fake()->createWithContent('layanan.php', '<?php echo "hai";');

        Livewire::test(CreateService::class)
            ->fillForm([
                'title' => ['id' => 'Layanan PHP'],
                'summary' => ['id' => 'Deskripsi'],
                'image_path' => $php,
            ])
            ->call('create')
            ->assertHasFormErrors(['image_path']);

        $this->assertDatabaseMissing('services', ['title->id' => 'Gambar Kegedean']);
        $this->assertDatabaseMissing('services', ['title->id' => 'Layanan SVG']);
        $this->assertDatabaseMissing('services', ['title->id' => 'Layanan PHP']);
    }

    public function test_admin_bisa_mengubah_layanan_lewat_halaman_edit(): void
    {
        $service = Service::query()->where('slug', 'instalasi-wtp-stp-wwtp')->firstOrFail();

        Livewire::test(EditService::class, ['record' => $service->getKey()])
            ->fillForm([
                'title' => ['id' => 'Instalasi WTP, STP, WWTP Baru', 'en' => 'WTP, STP, WWTP Installation'],
                'slug' => 'instalasi-wtp-stp-wwtp',
                'summary' => ['id' => 'Deskripsi baru layanan.', 'en' => 'New service description.'],
                'features' => [
                    ['id' => 'Poin baru', 'en' => 'New point'],
                ],
                'is_visible' => true,
                'show_in_footer' => true,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $service->refresh();

        // Judul berubah, slug tetap karena sudah diisi manual/tidak otomatis.
        $this->assertSame('Instalasi WTP, STP, WWTP Baru', $service->t('title', 'id'));
        $this->assertSame('instalasi-wtp-stp-wwtp', $service->slug);
        $this->assertSame('Deskripsi baru layanan.', $service->t('summary', 'id'));
        $this->assertCount(1, $service->features);
        $this->assertSame('Poin baru', $service->features[0]['id']);

        $this->get('/layanan')->assertOk()->assertSee('Instalasi WTP, STP, WWTP Baru');
    }

    public function test_naik_turun_dan_geser_urutan_layanan_tersimpan(): void
    {
        $services = Service::query()->ordered()->get();
        $pertama = $services->first();
        $kedua = $services->get(1);

        Livewire::test(ListServices::class)
            ->assertTableActionDisabled('naik', $pertama)
            ->callTableAction('turun', $pertama);

        $this->assertSame(2, $pertama->fresh()->sort_order);
        $this->assertSame(1, $kedua->fresh()->sort_order);

        Livewire::test(ListServices::class)->callTableAction('naik', $pertama);
        $this->assertSame(1, $pertama->fresh()->sort_order);

        $ids = Service::query()->ordered()->pluck('id')->all();
        Livewire::test(ListServices::class)->call('reorderTable', array_reverse($ids));

        $this->assertSame(array_reverse($ids), Service::query()->ordered()->pluck('id')->all());
    }

    public function test_layanan_bisa_disembunyikan_dan_dihapus_ke_sampah(): void
    {
        $perizinan = Service::query()->where('slug', 'perizinan')->firstOrFail();

        Livewire::test(EditService::class, ['record' => $perizinan->getKey()])
            ->fillForm([
                'title' => $perizinan->title,
                'slug' => $perizinan->slug,
                'summary' => $perizinan->summary,
                'features' => $perizinan->features,
                'is_visible' => false,
                'show_in_footer' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/layanan')->assertOk()->assertDontSee('Perizinan');
        $this->get('/')->assertOk()->assertDontSee('Perizinan');

        Livewire::test(ListServices::class)->callTableAction('delete', $perizinan);
        $this->assertSoftDeleted('services', ['id' => $perizinan->id]);

        Livewire::test(ListServices::class)->callTableAction('restore', $perizinan->getKey());
        $this->assertNull($perizinan->fresh()->deleted_at);
    }
}
