<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\UmumKontak;
use App\Filament\Resources\Certificates\Pages\CreateCertificate;
use App\Filament\Resources\Partners\Pages\CreatePartner;
use App\Filament\Resources\People\Pages\CreatePerson;
use App\Filament\Resources\Services\Pages\CreateService;
use App\Models\Partner;
use App\Models\Person;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class UploadSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');

        $this->actingAs(User::factory()->superAdmin()->create());

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    protected function berkasPhpMenyamar(string $nama): UploadedFile
    {
        return UploadedFile::fake()
            ->createWithContent($nama, '<?php echo "jahat"; ?>')
            ->mimeType('image/jpeg');
    }

    public function test_berkas_php_atau_svg_yang_menyamar_jadi_jpg_ditolak(): void
    {
        // Isi PHP dengan MIME yang diklaim image/jpeg.
        Livewire::test(CreatePartner::class)
            ->fillForm([
                'name' => 'Mitra PHP Menyamar',
                'logo_path' => $this->berkasPhpMenyamar('logo.jpg'),
            ])
            ->call('create')
            ->assertHasFormErrors(['logo_path']);

        // Isi SVG dengan MIME yang diklaim image/jpeg.
        $svgMenyamar = UploadedFile::fake()
            ->createWithContent('logo.jpg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')
            ->mimeType('image/jpeg');

        Livewire::test(CreateService::class)
            ->fillForm([
                'title' => ['id' => 'Layanan SVG Menyamar'],
                'summary' => ['id' => 'Deskripsi'],
                'image_path' => $svgMenyamar,
            ])
            ->call('create')
            ->assertHasFormErrors(['image_path']);

        // Berkas kosong dengan nama .jpg dan MIME image/jpeg (bukan gambar sungguhan).
        $kosong = UploadedFile::fake()->create('kosong.jpg', 10, 'image/jpeg');

        Livewire::test(CreateCertificate::class)
            ->fillForm([
                'title.id' => 'Sertifikat Kosong',
                'category' => 'PPPA',
                'image_path' => $kosong,
            ])
            ->call('create')
            ->assertHasFormErrors(['image_path']);

        Livewire::test(UmumKontak::class)
            ->fillForm(['logo_path' => UploadedFile::fake()->create('logo.jpg', 10, 'image/jpeg')])
            ->call('save')
            ->assertHasFormErrors(['logo_path']);

        $this->assertDatabaseMissing('partners', ['name' => 'Mitra PHP Menyamar']);
        $this->assertDatabaseMissing('services', ['title->id' => 'Layanan SVG Menyamar']);
        $this->assertDatabaseCount('certificates', 0);
        $this->assertNull(Setting::get('logo_path'));
    }

    public function test_gambar_lebih_lebar_dari_1920px_dikecilkan_proporsional(): void
    {
        Livewire::test(CreatePartner::class)
            ->fillForm([
                'name' => 'Mitra Gambar Lebar',
                'logo_path' => UploadedFile::fake()->image('lebar.png', 2400, 1200),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $partner = Partner::query()->where('name', 'Mitra Gambar Lebar')->firstOrFail();

        $this->assertMatchesRegularExpression('#^partners/[A-Za-z0-9]{40}\.png$#', $partner->logo_path);

        $info = getimagesizefromstring(Storage::disk('uploads')->get($partner->logo_path));
        $this->assertIsArray($info);
        $this->assertSame(1920, $info[0]);
        $this->assertSame(960, $info[1]);
    }

    public function test_foto_berukuran_30mb_dan_tidak_4_5_tetap_diterima(): void
    {
        $foto = UploadedFile::fake()->image('foto-hp.jpg', 1600, 1200)->size(30000);

        Livewire::test(CreatePerson::class)
            ->fillForm([
                'name' => 'Foto Dari HP',
                'photo_path' => $foto,
                'photo_position' => 'center',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $orang = Person::query()->where('name', 'Foto Dari HP')->firstOrFail();

        $this->assertMatchesRegularExpression('#^people/[A-Za-z0-9]{40}\.jpg$#', $orang->photo_path);
        Storage::disk('uploads')->assertExists($orang->photo_path);
    }

    public function test_gambar_yang_sudah_kecil_tidak_diperbesar_atau_diubah_ukurannya(): void
    {
        Livewire::test(CreateService::class)
            ->fillForm([
                'title' => ['id' => 'Layanan Gambar Kecil'],
                'summary' => ['id' => 'Deskripsi layanan.'],
                'image_path' => UploadedFile::fake()->image('kecil.png', 400, 200),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $service = Service::query()->where('slug', 'layanan-gambar-kecil')->firstOrFail();

        $this->assertMatchesRegularExpression('#^services/[A-Za-z0-9]{40}\.png$#', $service->image_path);

        $info = getimagesizefromstring(Storage::disk('uploads')->get($service->image_path));
        $this->assertIsArray($info);
        $this->assertSame(400, $info[0]);
        $this->assertSame(200, $info[1]);
    }

    public function test_gambar_webp_dan_jpg_besar_tetap_memakai_format_aslinya(): void
    {
        $jpg = UploadedFile::fake()->image('besar.jpg', 2200, 1100);
        $webp = UploadedFile::fake()->image('besar.webp', 2200, 1100);

        Livewire::test(CreatePartner::class)
            ->fillForm(['name' => 'Mitra JPG Besar', 'logo_path' => $jpg])
            ->call('create')
            ->assertHasNoFormErrors();

        $partner = Partner::query()->where('name', 'Mitra JPG Besar')->firstOrFail();
        $this->assertMatchesRegularExpression('#^partners/[A-Za-z0-9]{40}\.jpg$#', $partner->logo_path);
        $infoJpg = getimagesizefromstring(Storage::disk('uploads')->get($partner->logo_path));
        $this->assertSame([1920, 960], [$infoJpg[0], $infoJpg[1]]);

        Livewire::test(CreatePartner::class)
            ->fillForm(['name' => 'Mitra WebP Besar', 'logo_path' => $webp])
            ->call('create')
            ->assertHasNoFormErrors();

        $webpPartner = Partner::query()->where('name', 'Mitra WebP Besar')->firstOrFail();
        $this->assertMatchesRegularExpression('#^partners/[A-Za-z0-9]{40}\.webp$#', $webpPartner->logo_path);
        $infoWebp = getimagesizefromstring(Storage::disk('uploads')->get($webpPartner->logo_path));
        $this->assertSame([1920, 960], [$infoWebp[0], $infoWebp[1]]);
    }
}
