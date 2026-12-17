<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Menus\Pages\CreateMenu;
use App\Filament\Resources\Menus\Pages\EditMenu;
use App\Filament\Resources\Menus\Pages\ListMenus;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\User;
use Database\Seeders\MenuItemSeeder;
use Database\Seeders\PageSeeder;
use Database\Seeders\SettingSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class MenuResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');

        $this->actingAs(User::factory()->superAdmin()->create());

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->seed([SettingSeeder::class, PageSeeder::class, MenuItemSeeder::class]);
    }

    protected function menu(string $location, string $label): MenuItem
    {
        return MenuItem::query()
            ->where('location', $location)
            ->whereNull('parent_id')
            ->get()
            ->first(fn (MenuItem $item): bool => $item->t('label', 'id') === $label);
    }

    public function test_halaman_daftar_menu_bisa_dibuka_admin(): void
    {
        $this->get('/admin/menu')
            ->assertOk()
            ->assertSee('Menu')
            ->assertSee('Beranda')
            ->assertSee('Header');
    }

    public function test_admin_bisa_menambah_menu_utama_dengan_halaman(): void
    {
        $halaman = Page::factory()->create([
            'key' => null,
            'slug' => 'karier',
            'title' => ['id' => 'Karier', 'en' => 'Careers'],
        ]);

        $sebelum = MenuItem::query()->where('location', 'header')->whereNull('parent_id')->max('sort_order');

        Livewire::test(CreateMenu::class)
            ->fillForm([
                'location' => 'header',
                'label.id' => 'Karier',
                'label.en' => 'Careers',
                'page_id' => $halaman->id,
                'parent_id' => null,
                'is_visible' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $menu = MenuItem::query()->where('location', 'header')->get()
            ->first(fn (MenuItem $item): bool => $item->t('label', 'id') === 'Karier');

        $this->assertNotNull($menu);
        $this->assertSame('Careers', $menu->t('label', 'en'));
        $this->assertSame($sebelum + 1, $menu->sort_order);
        $this->assertSame($halaman->id, $menu->page_id);
        $this->assertTrue($menu->is_visible);

        $this->get('/')->assertOk()->assertSee('Karier')->assertSee(url('/halaman/karier'), false);
        $this->get('/en')->assertOk()->assertSee('Careers')->assertSee(url('/en/halaman/karier'), false);
    }

    public function test_admin_bisa_menambah_menu_dengan_url_bebas_dan_alamat_lama_dialihkan(): void
    {
        Livewire::test(CreateMenu::class)
            ->fillForm([
                'location' => 'header',
                'label.id' => 'Produk',
                'label.en' => 'Products',
                'page_id' => null,
                'url' => 'https://contoh.test/produk',
                'is_visible' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->get('/')->assertOk()->assertSee('https://contoh.test/produk', false);

        Livewire::test(CreateMenu::class)
            ->fillForm([
                'location' => 'header',
                'label.id' => 'Layanan Lama',
                'url' => 'layanan.html',
                'is_visible' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->get('/')->assertOk()->assertSee('href="'.url('/layanan').'"', false);
    }

    public function test_label_indonesia_wajib_diisi(): void
    {
        Livewire::test(CreateMenu::class)
            ->fillForm([
                'location' => 'header',
                'label.id' => '',
                'url' => 'https://contoh.test',
            ])
            ->call('create')
            ->assertHasFormErrors(['label.id']);
    }

    public function test_wajib_pilih_halaman_atau_isi_url(): void
    {
        Livewire::test(CreateMenu::class)
            ->fillForm([
                'location' => 'header',
                'label.id' => 'Tanpa Tujuan',
                'page_id' => null,
                'url' => '',
            ])
            ->call('create')
            ->assertHasFormErrors(['url']);
    }

    public function test_url_tidak_valid_dan_halaman_tidak_ada_ditolak(): void
    {
        Livewire::test(CreateMenu::class)
            ->fillForm([
                'location' => 'header',
                'label.id' => 'Aneh',
                'url' => 'javascript:alert(1)',
            ])
            ->call('create')
            ->assertHasFormErrors(['url']);

        Livewire::test(CreateMenu::class)
            ->fillForm([
                'location' => 'header',
                'label.id' => 'Halaman Hilang',
                'page_id' => 99999,
            ])
            ->call('create')
            ->assertHasFormErrors(['page_id']);
    }

    public function test_submenu_hanya_satu_tingkat(): void
    {
        $induk = $this->menu('header', 'Manajemen');

        // Submenu dari menu utama lokasi yang sama: boleh.
        Livewire::test(CreateMenu::class)
            ->fillForm([
                'location' => 'header',
                'label.id' => 'Visi Misi',
                'label.en' => 'Vision Mission',
                'page_id' => null,
                'url' => '/visi-misi',
                'parent_id' => $induk->id,
                'is_visible' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $anak = MenuItem::query()->where('parent_id', $induk->id)->get()
            ->first(fn (MenuItem $item): bool => $item->t('label', 'id') === 'Visi Misi');

        $this->assertNotNull($anak);
        $this->assertSame(3, $anak->sort_order); // masuk paling akhir di antara saudara

        // Submenu dari submenu: ditolak.
        Livewire::test(CreateMenu::class)
            ->fillForm([
                'location' => 'header',
                'label.id' => 'Terlalu Dalam',
                'url' => '/terlalu-dalam',
                'parent_id' => $anak->id,
            ])
            ->call('create')
            ->assertHasFormErrors(['parent_id']);

        // Induk beda lokasi: ditolak.
        $indukFooter = MenuItem::query()->where('location', 'footer')->whereNull('parent_id')->firstOrFail();

        Livewire::test(CreateMenu::class)
            ->fillForm([
                'location' => 'header',
                'label.id' => 'Salah Lokasi',
                'url' => '/salah-lokasi',
                'parent_id' => $indukFooter->id,
            ])
            ->call('create')
            ->assertHasFormErrors(['parent_id']);

        // Dirinya sendiri jadi induk: ditolak.
        Livewire::test(EditMenu::class, ['record' => $anak->getKey()])
            ->fillForm(['parent_id' => $anak->id])
            ->call('save')
            ->assertHasFormErrors(['parent_id']);
    }

    public function test_menu_yang_punya_submenu_tidak_bisa_dijadikan_submenu(): void
    {
        $induk = $this->menu('header', 'Manajemen');
        $lain = $this->menu('header', 'Portofolio');

        $this->assertTrue($induk->hasChildren());

        Livewire::test(EditMenu::class, ['record' => $induk->getKey()])
            ->fillForm(['parent_id' => $lain->id])
            ->call('save')
            ->assertHasFormErrors(['parent_id']);

        $this->assertNull($induk->fresh()->parent_id);
    }

    public function test_ubah_label_dan_toggle_tampil_mengubah_menu_di_website(): void
    {
        $menu = MenuItem::query()->create([
            'location' => 'footer',
            'label' => ['id' => 'Karir', 'en' => 'Career'],
            'url' => '/karir',
            'is_visible' => true,
        ]);

        $this->get('/')->assertOk()->assertSee('Karir');
        $this->get('/en')->assertOk()->assertSee('Career');

        Livewire::test(EditMenu::class, ['record' => $menu->getKey()])
            ->fillForm(['label.id' => 'Lowongan', 'label.en' => 'Jobs'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/')->assertOk()->assertSee('Lowongan')->assertDontSee('Karir');

        Livewire::test(ListMenus::class)
            ->call('updateTableColumnState', 'is_visible', (string) $menu->getKey(), false);

        $this->assertFalse($menu->fresh()->is_visible);
        $this->get('/')->assertOk()->assertDontSee('Lowongan');
        $this->get('/en')->assertOk()->assertDontSee('Jobs');
    }

    public function test_urutan_naik_turun_di_antara_saudara(): void
    {
        $beranda = $this->menu('header', 'Beranda');
        $tentang = $this->menu('header', 'Tentang Kami');

        $this->assertSame(1, $beranda->sort_order);
        $this->assertSame(2, $tentang->sort_order);
        $this->assertTrue($beranda->canMoveDown());
        $this->assertFalse($beranda->canMoveUp());

        Livewire::test(ListMenus::class)->assertTableActionDisabled('naik', $beranda);

        Livewire::test(ListMenus::class)
            ->callTableAction('turun', $beranda)
            ->assertHasNoTableActionErrors();

        $this->assertSame(2, $beranda->fresh()->sort_order);
        $this->assertSame(1, $tentang->fresh()->sort_order);

        $this->get('/')->assertOk()->assertSeeInOrder(['Tentang Kami', 'Beranda']);

        Livewire::test(ListMenus::class)->callTableAction('naik', $beranda);

        $this->assertSame(1, $beranda->fresh()->sort_order);
        $this->assertSame(2, $tentang->fresh()->sort_order);
    }

    public function test_urutan_submenu_tidak_mengganggu_menu_utama(): void
    {
        $induk = $this->menu('header', 'Manajemen');
        $anak = $induk->children()->get();

        $this->assertSame(['Manajemen', 'Tim Ahli'], $anak->map(fn ($m) => $m->t('label', 'id'))->all());

        Livewire::test(ListMenus::class)->callTableAction('turun', $anak->first());

        $this->assertSame(['Tim Ahli', 'Manajemen'], $induk->children()->get()->map(fn ($m) => $m->t('label', 'id'))->all());
        $this->assertSame([1, 2], $induk->children()->get()->pluck('sort_order')->all());
        // menu utama tidak berubah
        $this->assertSame(3, $induk->fresh()->sort_order);
        $this->assertSame(1, $this->menu('header', 'Beranda')->sort_order);
    }

    public function test_geser_baris_hanya_aktif_setelah_filter_lokasi_dan_kedudukan_dipilih(): void
    {
        $beranda = $this->menu('header', 'Beranda');
        $tentang = $this->menu('header', 'Tentang Kami');
        $manajemen = $this->menu('header', 'Manajemen'); // posisi 3, punya submenu

        // Tanpa filter: geser diabaikan.
        Livewire::test(ListMenus::class)
            ->call('reorderTable', [$manajemen->getKey(), $beranda->getKey(), $tentang->getKey()]);

        $this->assertSame([1, 2, 3], [$beranda->fresh()->sort_order, $tentang->fresh()->sort_order, $manajemen->fresh()->sort_order]);

        // Hanya filter lokasi (tanpa kedudukan): masih diabaikan.
        Livewire::test(ListMenus::class)
            ->filterTable('location', 'header')
            ->call('reorderTable', [$manajemen->getKey(), $beranda->getKey(), $tentang->getKey()]);

        $this->assertSame([1, 2, 3], [$beranda->fresh()->sort_order, $tentang->fresh()->sort_order, $manajemen->fresh()->sort_order]);

        // Lokasi Header + Kedudukan "Menu utama": geser tersimpan, submenu tidak tersentuh.
        Livewire::test(ListMenus::class)
            ->filterTable('location', 'header')
            ->filterTable('induk', 'utama')
            ->call('reorderTable', [$manajemen->getKey(), $beranda->getKey(), $tentang->getKey()]);

        $this->assertSame(1, $manajemen->fresh()->sort_order);
        $this->assertSame(2, $beranda->fresh()->sort_order);
        $this->assertSame(3, $tentang->fresh()->sort_order);
        $this->assertSame([1, 2], $manajemen->children()->get()->pluck('sort_order')->all());

        // Submenu Manajemen bisa diurutkan sendiri lewat filter kedudukan induknya.
        $anak = $manajemen->children()->get();

        Livewire::test(ListMenus::class)
            ->filterTable('location', 'header')
            ->filterTable('induk', $manajemen->id)
            ->call('reorderTable', [$anak->last()->getKey(), $anak->first()->getKey()]);

        $this->assertSame(['Tim Ahli', 'Manajemen'], $manajemen->children()->get()->map(fn ($m) => $m->t('label', 'id'))->all());
    }

    public function test_menghapus_menu_ikut_menghapus_submenunya(): void
    {
        $induk = $this->menu('header', 'Manajemen');

        $this->assertSame(2, MenuItem::query()->where('parent_id', $induk->id)->count());

        Livewire::test(ListMenus::class)->callTableAction('delete', $induk);

        $this->assertNull(MenuItem::query()->find($induk->id));
        $this->assertSame(0, MenuItem::query()->where('parent_id', $induk->id)->count());

        // Submenu satu-satunya di header ikut hilang -> tidak ada dropdown lagi di header.
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('class="nav-dropdown', $html);
    }

    public function test_submenu_footer_tampil_di_bawah_induknya(): void
    {
        $induk = $this->menu('footer', 'Tentang Kami');

        MenuItem::query()->create([
            'location' => 'footer',
            'parent_id' => $induk->id,
            'label' => ['id' => 'Magang', 'en' => 'Internship'],
            'url' => '/magang',
            'is_visible' => true,
        ]);

        $this->get('/')->assertOk()->assertSee('Magang')->assertSee('/magang', false);
        $this->get('/en')->assertOk()->assertSee('Internship');
    }

    public function test_semua_submenu_header_bisa_dibuka_di_hp_bukan_hanya_yang_pertama(): void
    {
        $induk = MenuItem::query()->create([
            'location' => 'header',
            'label' => ['id' => 'Info', 'en' => 'Info'],
            'url' => '#',
            'is_visible' => true,
        ]);

        MenuItem::query()->create([
            'location' => 'header',
            'parent_id' => $induk->id,
            'label' => ['id' => 'Berita', 'en' => 'News'],
            'url' => '/berita',
            'is_visible' => true,
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        // Dua menu induk punya submenu -> dua tombol .mobile-sub-toggle, tanpa id lama yang dobel.
        $this->assertSame(2, substr_count($html, 'mobile-sub-toggle w-full'));
        $this->assertStringNotContainsString('btn-mana-mobile', $html);
        $this->assertStringNotContainsString('sub-mana-mobile', $html);
        $this->assertStringNotContainsString('icon-mana-arrow', $html);
    }
}
