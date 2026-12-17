<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Filament\Resources\ManagementPlacements\Pages\CreatePlacement as CreateManagement;
use App\Filament\Resources\ManagementPlacements\Pages\ListPlacements as ListManagement;
use App\Filament\Resources\Menus\Pages\ListMenus;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Person;
use App\Models\PersonPlacement;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\MenuItemSeeder;
use Database\Seeders\PageSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TrashTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');

        $this->actingAs(User::factory()->superAdmin()->create());

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_kategori_masuk_sampah_mengosongkan_kategori_tulisan_lalu_bisa_dipulihkan_dan_dihapus_permanen(): void
    {
        $kategori = Category::factory()->create(['slug' => 'kesehatan-air']);
        $post = Post::factory()->create(['category_id' => $kategori->id]);

        Livewire::test(ListCategories::class)
            ->callTableAction('delete', $kategori)
            ->assertHasNoTableActionErrors();

        $this->assertSoftDeleted('categories', ['id' => $kategori->id]);
        $this->assertNull($post->fresh()->category_id);

        Livewire::test(ListCategories::class)
            ->filterTable('trashed', false)
            ->assertCanSeeTableRecords([$kategori])
            ->callTableAction('restore', $kategori);

        $this->assertNotSoftDeleted($kategori);
        $this->assertNull($post->fresh()->category_id);

        Livewire::test(ListCategories::class)->callTableAction('delete', $kategori);
        Livewire::test(ListCategories::class)
            ->filterTable('trashed', false)
            ->callTableAction('forceDelete', $kategori);

        $this->assertDatabaseMissing('categories', ['id' => $kategori->id]);
    }

    public function test_menghapus_menu_induk_ke_sampah_dan_memulihkannya_ikut_memulihkan_submenu(): void
    {
        $this->seed([PageSeeder::class, MenuItemSeeder::class]);

        $induk = MenuItem::query()
            ->where('location', 'header')
            ->whereNull('parent_id')
            ->get()
            ->first(fn (MenuItem $item): bool => $item->t('label', 'id') === 'Manajemen');

        $this->assertNotNull($induk);
        $this->assertSame(2, $induk->children()->count());

        Livewire::test(ListMenus::class)->callTableAction('delete', $induk);

        $this->assertSoftDeleted('menu_items', ['id' => $induk->id]);
        $this->assertSame(0, $induk->children()->count());
        $this->assertSame(2, MenuItem::onlyTrashed()->where('parent_id', $induk->id)->count());
        $this->get('/')->assertOk()->assertDontSee('class="nav-dropdown', false);

        Livewire::test(ListMenus::class)
            ->filterTable('trashed', false)
            ->callTableAction('restore', $induk);

        $this->assertNotSoftDeleted($induk);
        $this->assertSame(2, $induk->children()->count());
        $this->assertSame(0, MenuItem::onlyTrashed()->where('parent_id', $induk->id)->count());
        $this->get('/')->assertOk()->assertSee('class="nav-dropdown', false);
    }

    public function test_orang_yang_masih_punya_penempatan_di_sampah_tidak_bisa_ditambah_ulang_sebelum_dipulihkan(): void
    {
        $orang = Person::factory()->create(['name' => 'Ir. Wisnu Salman']);
        $penempatan = PersonPlacement::factory()->create([
            'person_id' => $orang->id,
            'group' => PersonPlacement::GROUP_MANAGEMENT,
        ]);

        Livewire::test(ListManagement::class)->callTableAction('delete', $penempatan);
        $this->assertSoftDeleted('person_placements', ['id' => $penempatan->id]);

        $hasil = Livewire::test(CreateManagement::class)
            ->fillForm([
                'person_id' => $orang->id,
                'person_name' => $orang->name,
                'level' => 1,
            ])
            ->call('create')
            ->assertHasFormErrors(['person_id' => 'unique']);

        $this->assertStringContainsString('Sampah', json_encode($hasil->instance()->getErrorBag()->toArray()));

        // Pulihkan: tidak perlu menambah ulang.
        Livewire::test(ListManagement::class)
            ->filterTable('trashed', false)
            ->callTableAction('restore', $penempatan);

        $this->assertNotSoftDeleted($penempatan);
        $this->assertSame(1, PersonPlacement::query()->where('person_id', $orang->id)->count());

        // Hapus permanen: baru boleh menambah ulang.
        Livewire::test(ListManagement::class)->callTableAction('delete', $penempatan);
        Livewire::test(ListManagement::class)
            ->filterTable('trashed', false)
            ->callTableAction('forceDelete', $penempatan);

        $this->assertDatabaseMissing('person_placements', ['id' => $penempatan->id]);

        Livewire::test(CreateManagement::class)
            ->fillForm([
                'person_id' => $orang->id,
                'person_name' => $orang->name,
                'level' => 1,
            ])
            ->call('create')
            ->assertHasNoFormErrors();
    }

    public function test_pengguna_di_sampah_ditolak_masuk_panel_dan_bisa_dipulihkan(): void
    {
        $editor = User::factory()->create(['name' => 'Editor Sampah']);
        $panel = Filament::getPanel('admin');

        $this->assertTrue($editor->canAccessPanel($panel));

        $editor->delete();

        $this->assertSoftDeleted('users', ['id' => $editor->id]);
        $this->assertFalse($editor->fresh()->canAccessPanel($panel));
        $this->assertFalse($editor->fresh()->isActiveSuperAdmin());

        $this->actingAs($editor->fresh())->get('/admin')->assertForbidden();

        $editor->restore();

        $this->assertTrue($editor->fresh()->canAccessPanel($panel));
        $this->actingAs($editor->fresh())->get('/admin')->assertOk();
    }

    public function test_bagian_halaman_dan_galeri_portofolio_masuk_sampah(): void
    {
        $page = Page::factory()->create(['slug' => 'uji-sampah', 'is_published' => true]);
        $section = PageSection::factory()->create([
            'page_id' => $page->id,
            'type' => PageSection::TYPE_RICH_TEXT,
            'heading' => ['id' => 'Judul Sampah', 'en' => 'Trash Title'],
        ]);

        $section->delete();

        $this->assertSoftDeleted('page_sections', ['id' => $section->id]);
        $this->assertSame(0, PageSection::query()->where('page_id', $page->id)->count());
        $this->assertSame(1, PageSection::withTrashed()->where('page_id', $page->id)->count());

        $section->restore();
        $this->assertNotSoftDeleted($section);
    }
}
