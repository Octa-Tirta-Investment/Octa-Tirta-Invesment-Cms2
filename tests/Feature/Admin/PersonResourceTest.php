<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\People\Pages\CreatePerson;
use App\Filament\Resources\People\Pages\EditPerson;
use App\Filament\Resources\People\Pages\ListPeople;
use App\Filament\Support\ImageUpload;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Person;
use App\Models\PersonPlacement;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PersonResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');

        $this->actingAs(User::factory()->superAdmin()->create());

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->siapkanHalamanPublik();
    }

    private function siapkanHalamanPublik(): void
    {
        $home = Page::factory()->create(['key' => 'home', 'slug' => 'beranda']);
        PageSection::factory()->create(['page_id' => $home->id, 'type' => 'certified_people']);

        $management = Page::factory()->create(['key' => 'management', 'slug' => 'manajemen']);
        PageSection::factory()->create([
            'page_id' => $management->id,
            'type' => 'people_list',
            'eyebrow' => ['id' => 'MANAJEMEN', 'en' => 'MANAGEMENT'],
            'heading' => ['id' => 'FOUNDER & CO-FOUNDER', 'en' => 'FOUNDER & CO-FOUNDER'],
            'data' => ['group' => 'management'],
        ]);

        $experts = Page::factory()->create(['key' => 'experts', 'slug' => 'tim-ahli']);
        PageSection::factory()->create([
            'page_id' => $experts->id,
            'type' => 'people_list',
            'eyebrow' => ['id' => 'TIM AHLI', 'en' => 'EXPERT TEAM'],
            'heading' => ['id' => 'Ahli Profesional & Berpengalaman', 'en' => 'Professional & Experienced Experts'],
            'data' => ['group' => 'expert'],
        ]);
    }

    public function test_halaman_data_orang_bisa_dibuka(): void
    {
        $orang = Person::factory()->create([
            'name' => 'Ir. Wisnu Salman',
            'education' => ['id' => 'Teknik Lingkungan ITB', 'en' => 'Environmental Engineering ITB'],
        ]);
        PersonPlacement::factory()->create([
            'person_id' => $orang->id,
            'group' => PersonPlacement::GROUP_MANAGEMENT,
        ]);

        $this->get('/admin/data-orang')
            ->assertOk()
            ->assertSee('Data Orang')
            ->assertSee('Ir. Wisnu Salman')
            ->assertSee('Teknik Lingkungan ITB')
            ->assertSee('Manajemen');
    }

    public function test_admin_bisa_menambah_orang_dengan_foto_dan_pendidikan(): void
    {
        Livewire::test(CreatePerson::class)
            ->fillForm([
                'name' => 'Budi Santoso',
                // Bukan 4:5: dulu ditolak aturan rasio, sekarang harus tetap diterima.
                'photo_path' => UploadedFile::fake()->image('foto.png', 1200, 800),
                'photo_position' => 'top',
                'education.id' => 'Teknik Kimia UI',
                'education.en' => 'Chemical Engineering UI',
                'bio.id' => 'Berpengalaman di bidang air.',
                'bio.en' => 'Experienced in water.',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $orang = Person::query()->where('name', 'Budi Santoso')->firstOrFail();

        $this->assertSame('Teknik Kimia UI', $orang->education['id']);
        $this->assertSame('Chemical Engineering UI', $orang->education['en']);
        $this->assertSame('Berpengalaman di bidang air.', $orang->bio['id']);
        $this->assertSame('top', $orang->photo_position);
        $this->assertMatchesRegularExpression('#^people/[A-Za-z0-9]{40}\.png$#', $orang->photo_path);
        Storage::disk('uploads')->assertExists($orang->photo_path);
    }

    public function test_foto_orang_bisa_diedit_opsional_tanpa_dipaksa_rasio_4_5(): void
    {
        Livewire::test(CreatePerson::class)
            ->assertFormFieldExists('photo_path', function ($field): bool {
                return $field->hasImageEditor()
                    && $field->getImageAspectRatio() === null
                    && ! $field->shouldAutomaticallyOpenImageEditorForAspectRatio();
            });
    }

    public function test_nama_wajib_diisi_dan_foto_berformat_salah_ditolak(): void
    {
        Livewire::test(CreatePerson::class)
            ->fillForm(['name' => ''])
            ->call('create')
            ->assertHasFormErrors(['name' => 'required']);

        $svg = UploadedFile::fake()->createWithContent(
            'foto.svg',
            '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"></svg>',
        );

        Livewire::test(CreatePerson::class)
            ->fillForm(['name' => 'Orang SVG', 'photo_path' => $svg])
            ->call('create')
            ->assertHasFormErrors(['photo_path']);

        $besar = UploadedFile::fake()->image('besar.png', 400, 500)->size(ImageUpload::maxKb() + 512);

        Livewire::test(CreatePerson::class)
            ->fillForm(['name' => 'Orang Besar', 'photo_path' => $besar])
            ->call('create')
            ->assertHasFormErrors(['photo_path']);

        $this->assertDatabaseMissing('people', ['name' => 'Orang SVG']);
        $this->assertDatabaseMissing('people', ['name' => 'Orang Besar']);
    }

    public function test_orang_yang_masih_punya_posisi_tidak_bisa_dihapus(): void
    {
        $orang = Person::factory()->create(['name' => 'Muhammad Khaliq Mantiri']);
        PersonPlacement::factory()->create([
            'person_id' => $orang->id,
            'group' => PersonPlacement::GROUP_MANAGEMENT,
        ]);

        Livewire::test(ListPeople::class)
            ->callTableAction('delete', $orang)
            ->assertNotified('Orang ini belum bisa dihapus');

        $this->assertNotSoftDeleted($orang);

        // Kalau posisinya dihapus, orangnya baru bisa dihapus.
        $orang->placements()->delete();

        Livewire::test(ListPeople::class)
            ->callTableAction('delete', $orang)
            ->assertNotified('Orang dipindah ke Sampah');

        $this->assertSoftDeleted($orang);
    }

    public function test_orang_di_sampah_bisa_dipulihkan(): void
    {
        $orang = Person::factory()->create(['name' => 'Orang Sampah']);
        $orang->delete();

        Livewire::test(ListPeople::class)
            ->filterTable('trashed', false)
            ->assertCanSeeTableRecords([$orang])
            ->callTableAction('restore', $orang);

        $this->assertNotSoftDeleted($orang);
    }

    public function test_ganti_nama_orang_berlaku_di_semua_bagian(): void
    {
        // Wisnu tampil di Manajemen dan Bersertifikat (Beranda).
        $orang = Person::factory()->create(['name' => 'Ir. Wisnu Salman']);
        PersonPlacement::factory()->create([
            'person_id' => $orang->id,
            'group' => PersonPlacement::GROUP_MANAGEMENT,
            'position_title' => ['id' => 'Advisor', 'en' => 'Advisor'],
        ]);
        PersonPlacement::factory()->create([
            'person_id' => $orang->id,
            'group' => PersonPlacement::GROUP_CERTIFIED,
            'position_title' => ['id' => 'Co-Founder', 'en' => 'Co-Founder'],
        ]);

        $this->get('/manajemen')->assertOk()->assertSee('Ir. Wisnu Salman');
        $this->get('/')->assertOk()->assertSee('Ir. Wisnu Salman');

        Livewire::test(EditPerson::class, ['record' => $orang->getRouteKey()])
            ->fillForm(['name' => 'Ir. Wisnu Salman, M.T.'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Ir. Wisnu Salman, M.T.', $orang->fresh()->name);

        $this->get('/manajemen')->assertOk()->assertSee('Ir. Wisnu Salman, M.T.')->assertDontSee('>Ir. Wisnu Salman<', false);
        $this->get('/')->assertOk()->assertSee('Ir. Wisnu Salman, M.T.');
    }
}
