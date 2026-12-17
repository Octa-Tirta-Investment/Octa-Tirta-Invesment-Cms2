<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Filament\Resources\Certificates\Pages\ListCertificates;
use App\Filament\Resources\CertifiedPlacements\Pages\ListPlacements as ListCertifiedPlacements;
use App\Filament\Resources\ExpertPlacements\Pages\ListPlacements as ListExpertPlacements;
use App\Filament\Resources\ManagementPlacements\Pages\ListPlacements as ListManagementPlacements;
use App\Filament\Resources\Menus\Pages\ListMenus;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Filament\Resources\Partners\Pages\ListPartners;
use App\Filament\Resources\People\Pages\ListPeople;
use App\Filament\Resources\Portfolios\Pages\ListPortfolios;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Resources\Services\Pages\ListServices;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Certificate;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Person;
use App\Models\PersonPlacement;
use App\Models\Portfolio;
use App\Models\Post;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\MenuItemSeeder;
use Database\Seeders\PageSeeder;
use Database\Seeders\PartnerSeeder;
use Database\Seeders\PersonSeeder;
use Database\Seeders\PortfolioSeeder;
use Database\Seeders\PostSeeder;
use Database\Seeders\ServiceSeeder;
use Database\Seeders\SettingSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $editor;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');

        $this->seed([
            SettingSeeder::class,
            PartnerSeeder::class,
            PersonSeeder::class,
            ServiceSeeder::class,
            PortfolioSeeder::class,
            PostSeeder::class,
            PageSeeder::class,
            MenuItemSeeder::class,
        ]);

        $this->admin = User::factory()->superAdmin()->create();
        $this->editor = User::factory()->create([
            'name' => 'Editor Uji',
            'email' => 'editor-uji@example.test',
            'role' => User::ROLE_EDITOR,
        ]);

        Category::factory()->count(2)->create();

        ActivityLog::factory()->create([
            'user_id' => $this->admin->id,
            'action' => 'created',
            'subject_type' => Post::class,
            'subject_id' => Post::query()->firstOrFail()->id,
            'changes' => ['new' => ['title' => 'Uji log']],
        ]);

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_semua_halaman_admin_daftar_tambah_dan_ubah_bisa_dibuka(): void
    {
        $manajemen = PersonPlacement::query()->where('group', PersonPlacement::GROUP_MANAGEMENT)->firstOrFail();
        $ahli = PersonPlacement::query()->where('group', PersonPlacement::GROUP_EXPERT)->firstOrFail();
        $bersertifikat = PersonPlacement::query()->where('group', PersonPlacement::GROUP_CERTIFIED)->firstOrFail();
        $sertifikat = Certificate::query()->firstOrFail();
        $orang = Person::query()->firstOrFail();
        $mitra = Partner::query()->firstOrFail();
        $menu = MenuItem::query()->firstOrFail();
        $halaman = Page::query()->where('key', 'home')->firstOrFail();
        $post = Post::query()->firstOrFail();
        $kategori = Category::query()->firstOrFail();
        $layanan = Service::query()->firstOrFail();
        $portofolio = Portfolio::query()->firstOrFail();

        $daftar = [
            '/admin',
            '/admin/profile',
            '/admin/manajemen',
            '/admin/tim-ahli',
            '/admin/bersertifikat',
            '/admin/sertifikat',
            '/admin/data-orang',
            '/admin/mitra',
            '/admin/menu',
            '/admin/pengaturan-umum',
            '/admin/teks-website',
            '/admin/pengguna',
            '/admin/log',
            '/admin/halaman',
            '/admin/artikel',
            '/admin/kategori',
            '/admin/layanan',
            '/admin/portofolio',
        ];

        $form = [
            '/admin/manajemen/create',
            "/admin/manajemen/{$manajemen->getKey()}/edit",
            '/admin/tim-ahli/create',
            "/admin/tim-ahli/{$ahli->getKey()}/edit",
            '/admin/bersertifikat/create',
            "/admin/bersertifikat/{$bersertifikat->getKey()}/edit",
            '/admin/sertifikat/create',
            "/admin/sertifikat/{$sertifikat->getKey()}/edit",
            '/admin/data-orang/create',
            "/admin/data-orang/{$orang->getKey()}/edit",
            '/admin/mitra/create',
            "/admin/mitra/{$mitra->getKey()}/edit",
            '/admin/menu/create',
            "/admin/menu/{$menu->getKey()}/edit",
            '/admin/pengguna/create',
            "/admin/pengguna/{$this->editor->getKey()}/edit",
            '/admin/halaman/create',
            "/admin/halaman/{$halaman->getKey()}/edit",
            '/admin/artikel/create',
            "/admin/artikel/{$post->getKey()}/edit",
            '/admin/kategori/create',
            "/admin/kategori/{$kategori->getKey()}/edit",
            '/admin/layanan/create',
            "/admin/layanan/{$layanan->getKey()}/edit",
            '/admin/portofolio/create',
            "/admin/portofolio/{$portofolio->getKey()}/edit",
        ];

        foreach (array_merge($daftar, $form) as $url) {
            $response = $this->get($url);

            $this->assertSame(200, $response->status(), "Halaman admin gagal dibuka: {$url}");
        }
    }

    public function test_pencarian_di_semua_tabel_admin_berfungsi(): void
    {
        $mitra = Partner::query()->firstOrFail();
        $orang = Person::query()->firstOrFail();
        $sertifikat = Certificate::query()->firstOrFail();
        $manajemen = PersonPlacement::query()->where('group', PersonPlacement::GROUP_MANAGEMENT)->firstOrFail();
        $menu = MenuItem::query()->where('location', MenuItem::LOCATION_HEADER)->whereNull('parent_id')->firstOrFail();
        $halaman = Page::query()->where('key', 'home')->firstOrFail();
        $post = Post::query()->firstOrFail();
        $kategori = Category::query()->firstOrFail();
        $layanan = Service::query()->firstOrFail();
        $portofolio = Portfolio::query()->firstOrFail();

        $kasus = [
            [ListPartners::class, $mitra->name, $mitra],
            [ListPeople::class, $orang->name, $orang],
            [ListCertificates::class, $sertifikat->category, $sertifikat],
            [ListManagementPlacements::class, $manajemen->person->name, $manajemen],
            [ListMenus::class, $menu->t('label', 'id'), $menu],
            [ListPages::class, $halaman->t('title', 'id'), $halaman],
            [ListPosts::class, $post->t('title', 'id'), $post],
            [ListCategories::class, $kategori->slug, $kategori],
            [ListServices::class, $layanan->t('title', 'id'), $layanan],
            [ListPortfolios::class, $portofolio->t('title', 'id'), $portofolio],
            [ListUsers::class, $this->editor->email, $this->editor],
        ];

        foreach ($kasus as [$kelas, $kata, $record]) {
            Livewire::test($kelas)
                ->searchTable($kata)
                ->assertCanSeeTableRecords([$record]);
        }
    }

    public function test_filter_di_semua_tabel_admin_berfungsi(): void
    {
        $halaman = Page::query()->where('key', 'home')->firstOrFail();
        $menu = MenuItem::query()->where('location', MenuItem::LOCATION_HEADER)->whereNull('parent_id')->firstOrFail();
        $post = Post::query()->firstOrFail();
        $layanan = Service::query()->firstOrFail();
        $portofolio = Portfolio::query()->firstOrFail();
        $manajemen = PersonPlacement::query()->where('group', PersonPlacement::GROUP_MANAGEMENT)->firstOrFail();
        $log = ActivityLog::query()->firstOrFail();

        Livewire::test(ListPages::class)
            ->filterTable('is_published', 1)
            ->assertCanSeeTableRecords([$halaman]);

        Livewire::test(ListMenus::class)
            ->filterTable('location', MenuItem::LOCATION_HEADER)
            ->filterTable('induk', 'utama')
            ->assertCanSeeTableRecords([$menu]);

        Livewire::test(ListPosts::class)
            ->filterTable('status', Post::STATUS_PUBLISHED)
            ->assertCanSeeTableRecords([$post]);

        Livewire::test(ListServices::class)
            ->filterTable('is_visible', 1)
            ->assertCanSeeTableRecords([$layanan]);

        Livewire::test(ListPortfolios::class)
            ->filterTable('status', Portfolio::STATUS_PUBLISHED)
            ->assertCanSeeTableRecords([$portofolio]);

        Livewire::test(ListManagementPlacements::class)
            ->filterTable('level', $manajemen->level)
            ->assertCanSeeTableRecords([$manajemen]);

        Livewire::test(ListUsers::class)
            ->filterTable('role', User::ROLE_EDITOR)
            ->assertCanSeeTableRecords([$this->editor]);

        Livewire::test(ListActivityLogs::class)
            ->filterTable('action', 'created')
            ->assertCanSeeTableRecords([$log]);

        $tabelDenganSampah = [
            ListPartners::class,
            ListPeople::class,
            ListCertificates::class,
            ListCategories::class,
            ListServices::class,
            ListPortfolios::class,
            ListPosts::class,
            ListMenus::class,
            ListPages::class,
            ListManagementPlacements::class,
            ListExpertPlacements::class,
            ListCertifiedPlacements::class,
            ListUsers::class,
        ];

        foreach ($tabelDenganSampah as $kelas) {
            Livewire::test($kelas)
                ->filterTable('trashed', false)
                ->assertOk();
        }
    }

    public function test_urutkan_kolom_dan_mode_urutkan_tabel_admin_berfungsi(): void
    {
        Livewire::test(ListUsers::class)
            ->sortTable('last_login_at', 'asc')
            ->assertOk()
            ->sortTable('last_login_at', 'desc')
            ->assertOk();

        Livewire::test(ListActivityLogs::class)
            ->sortTable('created_at', 'asc')
            ->assertOk()
            ->sortTable('created_at', 'desc')
            ->assertOk();

        $tabelUrut = [
            [ListPartners::class, Partner::query()->orderBy('sort_order')->pluck('id')->all()],
            [ListCertificates::class, Certificate::query()->orderBy('sort_order')->pluck('id')->all()],
            [ListCategories::class, Category::query()->orderBy('sort_order')->pluck('id')->all()],
            [ListServices::class, Service::query()->orderBy('sort_order')->pluck('id')->all()],
            [ListPortfolios::class, Portfolio::query()->orderBy('sort_order')->pluck('id')->all()],
        ];

        foreach ($tabelUrut as [$kelas, $ids]) {
            Livewire::test($kelas)
                ->call('toggleTableReordering')
                ->assertSet('isTableReordering', true)
                ->call('reorderTable', array_reverse($ids))
                ->call('toggleTableReordering')
                ->assertSet('isTableReordering', false);
        }

        foreach ([
            ListManagementPlacements::class,
            ListExpertPlacements::class,
            ListCertifiedPlacements::class,
        ] as $kelas) {
            $ids = PersonPlacement::query()
                ->where('group', match ($kelas) {
                    ListManagementPlacements::class => PersonPlacement::GROUP_MANAGEMENT,
                    ListExpertPlacements::class => PersonPlacement::GROUP_EXPERT,
                    default => PersonPlacement::GROUP_CERTIFIED,
                })
                ->orderBy('level')
                ->orderBy('sort_order')
                ->pluck('id')
                ->all();

            Livewire::test($kelas)
                ->filterTable('level', PersonPlacement::query()->whereIn('id', $ids)->value('level'))
                ->call('toggleTableReordering')
                ->assertSet('isTableReordering', true)
                ->call('reorderTable', array_reverse($ids))
                ->call('toggleTableReordering')
                ->assertSet('isTableReordering', false);
        }

        $menuIds = MenuItem::query()
            ->where('location', MenuItem::LOCATION_HEADER)
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->pluck('id')
            ->all();

        Livewire::test(ListMenus::class)
            ->filterTable('location', MenuItem::LOCATION_HEADER)
            ->filterTable('induk', 'utama')
            ->call('toggleTableReordering')
            ->assertSet('isTableReordering', true)
            ->call('reorderTable', array_reverse($menuIds))
            ->call('toggleTableReordering')
            ->assertSet('isTableReordering', false);
    }
}
