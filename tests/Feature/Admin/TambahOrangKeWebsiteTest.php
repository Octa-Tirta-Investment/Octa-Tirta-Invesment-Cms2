<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\ManagementPlacements\Pages\CreatePlacement as CreateManagement;
use App\Filament\Resources\People\Pages\CreatePerson;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Person;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Alur pemilik: tambah anggota baru di admin CMS -> langsung muncul di website
 * (halaman publik CMS dan data JSON yang dibaca website utama).
 */
class TambahOrangKeWebsiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->superAdmin()->create());

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $management = Page::factory()->create(['key' => 'management', 'slug' => 'manajemen']);
        PageSection::factory()->create([
            'page_id' => $management->id,
            'type' => 'people_list',
            'eyebrow' => ['id' => 'MANAJEMEN', 'en' => 'MANAGEMENT'],
            'heading' => ['id' => 'FOUNDER & CO-FOUNDER', 'en' => 'FOUNDER & CO-FOUNDER'],
            'data' => ['group' => 'management'],
        ]);
    }

    public function test_orang_baru_dari_admin_langsung_terbaca_website(): void
    {
        // 1. Tambah Data Orang di admin.
        Livewire::test(CreatePerson::class)
            ->fillForm([
                'name' => 'Karyawan Baru',
                'photo_position' => 'center',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $orang = Person::query()->where('name', 'Karyawan Baru')->firstOrFail();

        // 2. Tautan "Tempatkan di Manajemen" membawa ?person=ID -> orang langsung terpilih.
        Livewire::withQueryParams(['person' => $orang->id])
            ->test(CreateManagement::class)
            ->assertSchemaStateSet([
                'person_id' => $orang->id,
                'person_name' => 'Karyawan Baru',
            ])
            ->fillForm([
                'position_title.id' => 'Analis Air',
                'position_title.en' => 'Water Analyst',
                'level' => 1,
                'is_visible' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        // 3. Halaman publik CMS menampilkannya.
        $this->get('/manajemen')->assertOk()->assertSee('Karyawan Baru');

        // 4. Data JSON yang dibaca website utama (octatirtainvestment.com) ikut berubah.
        $penempatan = collect($this->getJson('/api/public/person_placements?lang=id')->json('data'));
        $this->assertContains($orang->id, $penempatan->pluck('person_id')->all());

        $baris = $penempatan->firstWhere('person_id', $orang->id);
        $this->assertSame('Analis Air', $baris['position_title']);

        $orangJson = collect($this->getJson('/api/public/people?lang=id')->json('data'))->keyBy('id');
        $this->assertSame('Karyawan Baru', $orangJson[$orang->id]['name']);
    }
}
