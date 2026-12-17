<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\CertifiedPlacements\Pages\ListPlacements as ListCertified;
use App\Filament\Resources\ExpertPlacements\Pages\CreatePlacement as CreateExpert;
use App\Filament\Resources\ManagementPlacements\Pages\CreatePlacement as CreateManagement;
use App\Filament\Resources\ManagementPlacements\Pages\EditPlacement as EditManagement;
use App\Filament\Resources\ManagementPlacements\Pages\ListPlacements as ListManagement;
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

class PlacementResourceTest extends TestCase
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

    private function penempatan(
        string $nama,
        string $group = PersonPlacement::GROUP_MANAGEMENT,
        int $level = 1,
        int $sort = 1,
        ?array $jabatan = ['id' => 'Anggota', 'en' => 'Member'],
    ): PersonPlacement {
        $orang = Person::factory()->create(['name' => $nama]);

        return PersonPlacement::factory()->create([
            'person_id' => $orang->id,
            'group' => $group,
            'level' => $level,
            'sort_order' => $sort,
            'position_title' => $jabatan,
        ]);
    }

    public function test_tiga_menu_penempatan_bisa_dibuka_dan_terpisah_per_bagian(): void
    {
        $manajemen = $this->penempatan('Alpha');
        $ahli = $this->penempatan('Beta', PersonPlacement::GROUP_EXPERT, jabatan: null);

        $this->get('/admin/manajemen')->assertOk()->assertSee('Alpha')->assertDontSee('Beta');
        $this->get('/admin/tim-ahli')->assertOk()->assertSee('Beta')->assertDontSee('Alpha');
        $this->get('/admin/bersertifikat')->assertOk();

        // Data Manajemen tidak bisa dibuka lewat menu Tim Ahli.
        $this->get('/admin/tim-ahli/'.$manajemen->id.'/edit')->assertNotFound();
        $this->get('/admin/manajemen/'.$ahli->id.'/edit')->assertNotFound();
    }

    public function test_daftar_diurutkan_tingkat_lalu_urutan(): void
    {
        $bawahKedua = $this->penempatan('Bawah Kedua', level: 2, sort: 2);
        $atasKedua = $this->penempatan('Atas Kedua', level: 1, sort: 2);
        $atasPertama = $this->penempatan('Atas Pertama', level: 1, sort: 1);
        $bawahPertama = $this->penempatan('Bawah Pertama', level: 2, sort: 1);

        Livewire::test(ListManagement::class)
            ->assertCanSeeTableRecords([$atasPertama, $atasKedua, $bawahPertama, $bawahKedua], inOrder: true);
    }

    public function test_admin_bisa_menambah_orang_dari_data_orang_ke_manajemen(): void
    {
        $this->penempatan('Sudah Ada', level: 1, sort: 3);

        $orang = Person::factory()->create(['name' => 'Muhammad Khaliq Mantiri']);

        Livewire::test(CreateManagement::class)
            ->fillForm([
                'person_id' => $orang->id,
                'person_name' => $orang->name,
                'position_title.id' => 'Founder, Board of Director',
                'position_title.en' => 'Founder, Board of Director',
                'level' => 1,
                'is_visible' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $penempatan = PersonPlacement::query()->where('person_id', $orang->id)->firstOrFail();

        $this->assertSame(PersonPlacement::GROUP_MANAGEMENT, $penempatan->group);
        // Masuk urutan terakhir tingkat 1 (nilai terbesar sebelumnya 3).
        $this->assertSame(4, $penempatan->sort_order);

        $this->get('/manajemen')
            ->assertOk()
            ->assertSee('Muhammad Khaliq Mantiri')
            ->assertSee('Founder')
            ->assertSee('Board of Director');
    }

    public function test_memilih_orang_otomatis_mengisi_nama_dan_foto_orang(): void
    {
        $orang = Person::factory()->create([
            'name' => 'Ignatius Nicodemus',
            'photo_path' => 'legacy/ignatius.png',
        ]);

        Livewire::test(CreateManagement::class)
            ->set('data.person_id', $orang->id)
            ->assertSchemaStateSet([
                'person_name' => 'Ignatius Nicodemus',
                'person_photo' => 'legacy/ignatius.png',
            ]);
    }

    public function test_admin_bisa_membuat_orang_baru_dari_form_penempatan(): void
    {
        Livewire::test(CreateManagement::class)
            ->callFormComponentAction('person_id', 'createOption', data: [
                'name' => 'Orang Baru',
                'photo_path' => UploadedFile::fake()->image('orang.png', 800, 1000),
            ])
            ->assertHasNoFormErrors();

        $orang = Person::query()->where('name', 'Orang Baru')->first();

        $this->assertNotNull($orang);
        $this->assertMatchesRegularExpression('#^people/[A-Za-z0-9]{40}\.png$#', $orang->photo_path);
        Storage::disk('uploads')->assertExists($orang->photo_path);
    }

    public function test_orang_yang_sama_tidak_bisa_dua_kali_di_bagian_yang_sama(): void
    {
        $orang = Person::factory()->create(['name' => 'Putra Darma Purba']);
        PersonPlacement::factory()->create([
            'person_id' => $orang->id,
            'group' => PersonPlacement::GROUP_MANAGEMENT,
        ]);

        Livewire::test(CreateManagement::class)
            ->fillForm([
                'person_id' => $orang->id,
                'person_name' => $orang->name,
                'level' => 1,
            ])
            ->call('create')
            ->assertHasFormErrors(['person_id' => 'unique']);

        // Di bagian lain (Tim Ahli) orang yang sama masih boleh.
        Livewire::test(CreateExpert::class)
            ->fillForm([
                'person_id' => $orang->id,
                'person_name' => $orang->name,
                'level' => 1,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(2, PersonPlacement::query()->where('person_id', $orang->id)->count());
    }

    public function test_edit_penempatan_mengubah_nama_dan_foto_orang_di_semua_bagian(): void
    {
        Storage::disk('uploads')->put('legacy/wisnu.jpeg', UploadedFile::fake()->image('wisnu.jpg', 400, 500)->get());

        $orang = Person::factory()->create(['name' => 'Ir. Wisnu Salman', 'photo_path' => 'legacy/wisnu.jpeg']);
        $manajemen = PersonPlacement::factory()->create([
            'person_id' => $orang->id,
            'group' => PersonPlacement::GROUP_MANAGEMENT,
            'position_title' => ['id' => 'Advisor', 'en' => 'Advisor'],
        ]);
        PersonPlacement::factory()->create([
            'person_id' => $orang->id,
            'group' => PersonPlacement::GROUP_CERTIFIED,
            'position_title' => ['id' => 'Co-Founder', 'en' => 'Co-Founder'],
        ]);

        Livewire::test(EditManagement::class, ['record' => $manajemen->getRouteKey()])
            ->assertSchemaStateSet(['person_name' => 'Ir. Wisnu Salman', 'person_photo' => 'legacy/wisnu.jpeg'])
            // Catatan tes: Livewire Test menggabungkan unggahan baru dengan file lama saat
            // field sudah berisi; kosongkan dulu supaya dianggap mengganti foto (seperti di browser).
            ->set('data.person_photo', [])
            ->fillForm([
                'person_name' => 'Ir. Wisnu Salman, M.T.',
                'person_photo' => UploadedFile::fake()->image('baru.png', 800, 1000),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $orang->refresh();

        $this->assertSame('Ir. Wisnu Salman, M.T.', $orang->name);
        $this->assertMatchesRegularExpression('#^people/[A-Za-z0-9]{40}\.png$#', $orang->photo_path);
        Storage::disk('uploads')->assertExists($orang->photo_path);

        // Nama baru berlaku di Manajemen dan di kartu Bersertifikat (Beranda).
        $this->get('/manajemen')->assertOk()->assertSee('Ir. Wisnu Salman, M.T.');
        $this->get('/')->assertOk()->assertSee('Ir. Wisnu Salman, M.T.');
    }

    public function test_naik_dan_turun_menukar_posisi_dalam_tingkat_yang_sama(): void
    {
        $a = $this->penempatan('Alpha', level: 1, sort: 1);
        $b = $this->penempatan('Beta', level: 1, sort: 2);
        $c = $this->penempatan('Gamma', level: 1, sort: 3);
        $bawah = $this->penempatan('Delta', level: 2, sort: 1);

        Livewire::test(ListManagement::class)
            ->assertTableActionDisabled('naik', $a)
            ->assertTableActionEnabled('turun', $a)
            ->assertTableActionDisabled('turun', $c)
            ->assertTableActionDisabled('naik_tingkat', $a)
            ->assertTableActionEnabled('turun_tingkat', $a)
            ->callTableAction('turun', $a);

        // Urutan tingkat 1 menjadi Beta, Alpha, Gamma; tingkat 2 tidak tersentuh.
        $this->assertSame([1, 2, 3], [$b->fresh()->sort_order, $a->fresh()->sort_order, $c->fresh()->sort_order]);
        $this->assertSame(1, $bawah->fresh()->sort_order);

        $this->get('/manajemen')->assertOk()->assertSeeInOrder(['Beta', 'Alpha', 'Gamma', 'Delta']);

        Livewire::test(ListManagement::class)->callTableAction('naik', $c->fresh());

        $this->assertSame([1, 2, 3], [$b->fresh()->sort_order, $c->fresh()->sort_order, $a->fresh()->sort_order]);
        $this->get('/manajemen')->assertOk()->assertSeeInOrder(['Beta', 'Gamma', 'Alpha', 'Delta']);
    }

    public function test_naik_dan_turun_tingkat_memindahkan_baris_masuk_urutan_terakhir(): void
    {
        $a = $this->penempatan('Alpha', level: 1, sort: 1);
        $b = $this->penempatan('Beta', level: 1, sort: 2);
        $c = $this->penempatan('Gamma', level: 2, sort: 1);

        Livewire::test(ListManagement::class)->callTableAction('turun_tingkat', $a);

        $a->refresh();
        $this->assertSame(2, $a->level);
        $this->assertSame(2, $a->sort_order, 'Masuk urutan terakhir tingkat tujuan (setelah Gamma).');

        $html = $this->get('/manajemen')->assertOk()->getContent();
        // Satu baris per tingkat: tingkat 1 hanya Beta, tingkat 2 Gamma lalu Alpha.
        $this->assertSame(2, substr_count($html, 'class="team-level"'));
        $this->assertMatchesRegularExpression('/data-tingkat="1".*?Beta.*?<\/div>\s*<div class="team-level" data-tingkat="2".*?Gamma.*?Alpha/s', $html);

        // Naik tingkat: Gamma masuk tingkat 1 urutan terakhir.
        Livewire::test(ListManagement::class)->callTableAction('naik_tingkat', $c->fresh());

        $c->refresh();
        $this->assertSame(1, $c->level);
        $this->assertSame(2, $c->sort_order, 'Masuk urutan terakhir tingkat tujuan (setelah Beta).');

        $this->get('/manajemen')->assertOk()->assertSeeInOrder(['Beta', 'Gamma', 'Alpha']);
    }

    public function test_turun_tingkat_berhenti_di_tingkat_5(): void
    {
        $palingBawah = $this->penempatan('Paling Bawah', level: 5, sort: 1);

        $this->assertFalse($palingBawah->canMoveLevelDown());
        $this->assertFalse($palingBawah->moveLevelDown());
        $this->assertSame(5, $palingBawah->fresh()->level);

        Livewire::test(ListManagement::class)->assertTableActionDisabled('turun_tingkat', $palingBawah);
    }

    public function test_geser_baris_hanya_aktif_setelah_filter_tingkat_dipilih(): void
    {
        $a = $this->penempatan('Alpha', level: 1, sort: 1);
        $b = $this->penempatan('Beta', level: 1, sort: 2);
        $c = $this->penempatan('Gamma', level: 1, sort: 3);
        $bawah = $this->penempatan('Delta', level: 2, sort: 1);

        // Tanpa filter Tingkat: geser diabaikan.
        Livewire::test(ListManagement::class)
            ->call('reorderTable', [$c->getKey(), $a->getKey(), $b->getKey()]);

        $this->assertSame([1, 2, 3], [$a->fresh()->sort_order, $b->fresh()->sort_order, $c->fresh()->sort_order]);

        // Dengan filter Tingkat 1: geser tersimpan, tingkat lain tidak tersentuh.
        Livewire::test(ListManagement::class)
            ->filterTable('level', 1)
            ->call('reorderTable', [$c->getKey(), $a->getKey(), $b->getKey()]);

        $this->assertSame([1, 2, 3], [$c->fresh()->sort_order, $a->fresh()->sort_order, $b->fresh()->sort_order]);
        $this->assertSame(1, $bawah->fresh()->sort_order);

        $this->get('/manajemen')->assertOk()->assertSeeInOrder(['Gamma', 'Alpha', 'Beta', 'Delta']);
    }

    public function test_toggle_tampil_menyembunyikan_orang_dari_halaman_manajemen(): void
    {
        $penempatan = $this->penempatan('Mitra Tersembunyi');

        $this->get('/manajemen')->assertOk()->assertSee('Mitra Tersembunyi');

        Livewire::test(ListManagement::class)
            ->call('updateTableColumnState', 'is_visible', (string) $penempatan->getKey(), false);

        $this->assertFalse($penempatan->fresh()->is_visible);
        $this->get('/manajemen')->assertOk()->assertDontSee('Mitra Tersembunyi');

        Livewire::test(ListManagement::class)
            ->call('updateTableColumnState', 'is_visible', (string) $penempatan->getKey(), true);

        $this->get('/manajemen')->assertOk()->assertSee('Mitra Tersembunyi');
    }

    public function test_orang_yang_dihapus_tidak_tampil_di_halaman_publik(): void
    {
        $penempatan = $this->penempatan('Orang Terhapus');
        $penempatan->person->delete();

        $this->get('/manajemen')->assertOk()->assertDontSee('Orang Terhapus');
        $this->get('/')->assertOk()->assertDontSee('Orang Terhapus');
    }

    public function test_tim_ahli_menampilkan_pendidikan_sebagai_badge(): void
    {
        $orang = Person::factory()->create([
            'name' => 'Jonathan Friedrich Saragi',
            'education' => ['id' => 'Teknik Lingkungan ITB', 'en' => 'Environmental Engineering ITB'],
        ]);
        PersonPlacement::factory()->create([
            'person_id' => $orang->id,
            'group' => PersonPlacement::GROUP_EXPERT,
            'position_title' => null,
            'level' => 1,
            'sort_order' => 1,
        ]);

        $this->get('/tim-ahli')
            ->assertOk()
            ->assertSee('Jonathan Friedrich Saragi')
            ->assertSee('major-badge', false)
            ->assertSee('Teknik Lingkungan ITB');

        $this->get('/en/tim-ahli')
            ->assertOk()
            ->assertSee('EXPERT TEAM')
            ->assertSee('Environmental Engineering ITB');
    }

    public function test_penempatan_bersertifikat_tampil_di_beranda(): void
    {
        $orang = Person::factory()->create(['name' => 'Muhammad Khaliq Mantiri']);
        $penempatan = PersonPlacement::factory()->create([
            'person_id' => $orang->id,
            'group' => PersonPlacement::GROUP_CERTIFIED,
            'position_title' => ['id' => 'Founder', 'en' => 'Founder'],
            'level' => 1,
            'sort_order' => 1,
        ]);

        $this->get('/')->assertOk()->assertSee('Muhammad Khaliq Mantiri')->assertSee('FOUNDER');

        Livewire::test(ListCertified::class)
            ->call('updateTableColumnState', 'is_visible', (string) $penempatan->getKey(), false);

        $this->get('/')->assertOk()->assertDontSee('Muhammad Khaliq Mantiri');
    }

    public function test_hapus_penempatan_tidak_menghapus_orangnya(): void
    {
        $penempatan = $this->penempatan('Orang Tetap Ada');
        $orang = $penempatan->person;

        Livewire::test(ListManagement::class)->callTableAction('delete', $penempatan);

        $this->assertSoftDeleted('person_placements', ['id' => $penempatan->id]);
        $this->assertNotSoftDeleted($orang);
        $this->get('/manajemen')->assertOk()->assertDontSee('Orang Tetap Ada');
    }
}
