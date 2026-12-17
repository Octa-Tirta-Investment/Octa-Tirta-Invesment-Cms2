<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Person;
use App\Models\PersonPlacement;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PerformanceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<int, string>
     */
    protected function catatKueri(callable $aksi): array
    {
        $daftar = [];

        DB::listen(function ($query) use (&$daftar): void {
            $daftar[] = $query->sql;
        });

        $aksi();

        return $daftar;
    }

    protected function jumlahKueri(array $daftar, string $tabel): int
    {
        return count(array_filter(
            $daftar,
            fn (string $sql): bool => (bool) preg_match('/from ["`]?'.preg_quote($tabel, '/').'["`]?/i', $sql),
        ));
    }

    public function test_pengaturan_hanya_dibaca_satu_kali_per_permintaan_beranda(): void
    {
        Storage::fake('uploads');
        $this->seed(DatabaseSeeder::class);

        $kueri = $this->catatKueri(fn () => $this->get('/')->assertOk());

        $this->assertLessThanOrEqual(
            1,
            $this->jumlahKueri($kueri, 'settings'),
            'Tabel settings dibaca berulang kali di satu halaman (N+1).',
        );
    }

    public function test_daftar_blog_tidak_mengambil_kategori_satu_per_tulisan(): void
    {
        Storage::fake('uploads');
        $this->seed(DatabaseSeeder::class);

        foreach (Category::factory()->count(4)->create() as $kategori) {
            Post::factory()->published()->count(2)->create(['category_id' => $kategori->id]);
        }

        $kueri = $this->catatKueri(fn () => $this->get('/blog')->assertOk());

        $this->assertLessThanOrEqual(2, $this->jumlahKueri($kueri, 'categories'));

        $lazy = array_filter(
            $kueri,
            fn (string $sql): bool => (bool) preg_match('/from ["`]?categories["`]? where ["`]?categories["`]?\.["`]?id["`]? = /i', $sql),
        );

        $this->assertSame([], array_values($lazy), 'Kategori diambil satu per satu (lazy loading).');
    }

    public function test_tabel_menu_admin_memuat_induk_dan_halaman_sekaligus(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $page = Page::factory()->create(['key' => 'blog', 'slug' => 'blog']);
        $page2 = Page::factory()->create(['key' => 'contact', 'slug' => 'hubungi-kami']);
        $induk = MenuItem::factory()->create(['label' => ['id' => 'Induk', 'en' => 'Parent']]);

        for ($i = 0; $i < 5; $i++) {
            MenuItem::factory()->create([
                'parent_id' => $induk->id,
                'page_id' => $i % 2 === 0 ? $page->id : $page2->id,
                'label' => ['id' => 'Anak '.$i, 'en' => 'Child '.$i],
            ]);
        }

        $kueri = $this->catatKueri(fn () => $this->get('/admin/menu')->assertOk());

        $lazyMenu = array_filter(
            $kueri,
            fn (string $sql): bool => (bool) preg_match('/from ["`]?menu_items["`]? where ["`]?menu_items["`]?\.["`]?id["`]? = /i', $sql),
        );
        $lazyPage = array_filter(
            $kueri,
            fn (string $sql): bool => (bool) preg_match('/from ["`]?pages["`]? where ["`]?pages["`]?\.["`]?id["`]? = /i', $sql),
        );

        $this->assertSame([], array_values($lazyMenu), 'Induk menu diambil satu per satu.');
        $this->assertSame([], array_values($lazyPage), 'Halaman menu diambil satu per satu.');
    }

    public function test_tabel_data_orang_admin_memuat_penempatan_sekaligus(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $home = Page::factory()->create(['key' => 'home', 'slug' => 'beranda']);
        PageSection::factory()->create(['page_id' => $home->id, 'type' => 'certified_people']);

        for ($i = 0; $i < 5; $i++) {
            $orang = Person::factory()->create(['name' => 'Orang '.$i]);
            PersonPlacement::factory()->create([
                'person_id' => $orang->id,
                'group' => PersonPlacement::GROUP_MANAGEMENT,
            ]);
        }

        $kueri = $this->catatKueri(fn () => $this->get('/admin/data-orang')->assertOk());

        $lazy = array_filter(
            $kueri,
            fn (string $sql): bool => (bool) preg_match('/from ["`]?person_placements["`]? where ["`]?person_placements["`]?\.["`]?person_id["`]? = /i', $sql),
        );

        $this->assertSame([], array_values($lazy), 'Penempatan orang diambil satu per satu.');
    }
}
