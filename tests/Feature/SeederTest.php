<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Certificate;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Partner;
use App\Models\Person;
use App\Models\PersonPlacement;
use App\Models\Portfolio;
use App\Models\Post;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use App\Support\LegacyMedia;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var array<string, array{env: mixed, server: mixed}>
     */
    private array $envCadangan = [];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');

        $this->setEnv('ADMIN_EMAIL', 'admin@octa.test');
        $this->setEnv('ADMIN_PASSWORD', 'RahasiaSekali#2026');
    }

    protected function tearDown(): void
    {
        foreach ($this->envCadangan as $key => $nilai) {
            $_ENV[$key] = $nilai['env'];
            $_SERVER[$key] = $nilai['server'];
        }

        $this->envCadangan = [];

        parent::tearDown();
    }

    private function setEnv(string $key, string $value): void
    {
        if (! array_key_exists($key, $this->envCadangan)) {
            $this->envCadangan[$key] = [
                'env' => $_ENV[$key] ?? null,
                'server' => $_SERVER[$key] ?? null,
            ];
        }

        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }

    /**
     * Jumlah yang diharapkan (docs/database.md §5 + docs/audit-legacy.md).
     *
     * @return array<string, int>
     */
    private function jumlahSekarang(): array
    {
        return [
            'partners' => Partner::withTrashed()->count(),
            'people' => Person::withTrashed()->count(),
            'person_placements' => PersonPlacement::count(),
            'certificates' => Certificate::withTrashed()->count(),
            'categories' => Category::count(),
            'posts' => Post::withTrashed()->count(),
            'services' => Service::withTrashed()->count(),
            'portfolios' => Portfolio::withTrashed()->count(),
            'pages' => Page::withTrashed()->count(),
            'page_sections' => PageSection::withTrashed()->count(),
            'menu_items' => MenuItem::count(),
            'settings' => Setting::count(),
        ];
    }

    public function test_seeder_mengisi_jumlah_data_sesuai_harapan(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame([
            'partners' => 12,
            'people' => 8,
            'person_placements' => 10,
            'certificates' => 4,
            'categories' => 0,
            'posts' => 2,          // legacy blog.html memuat 2 artikel (docs menulis 1)
            'services' => 5,
            'portfolios' => 1,
            'pages' => 8,
            'page_sections' => 17,
            'menu_items' => 13,    // 7 header + 2 submenu + 4 footer
            'settings' => 55,      // 13 pengaturan umum + 42 teks website (38 teks + 4 label tombol bahasa)
        ], $this->jumlahSekarang());
    }

    public function test_dijalankan_dua_kali_jumlahnya_tetap(): void
    {
        $this->seed(DatabaseSeeder::class);
        $pertama = $this->jumlahSekarang();

        $this->seed(DatabaseSeeder::class);
        $kedua = $this->jumlahSekarang();

        $this->assertSame($pertama, $kedua);
        $this->assertSame(1, User::count());
    }

    public function test_seeder_tidak_menimpa_perubahan_admin(): void
    {
        $this->seed(DatabaseSeeder::class);

        $partner = Partner::where('name', 'BAIS')->firstOrFail();
        $partner->update(['name' => 'BAIS Diubah Admin']);

        $service = Service::where('slug', 'perizinan')->firstOrFail();
        $service->update(['title' => ['id' => 'Judul Baru', 'en' => 'New Title']]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame('BAIS Diubah Admin', $partner->fresh()->name);
        $this->assertSame('Judul Baru', $service->fresh()->title['id']);
        $this->assertSame(12, Partner::count());
    }

    public function test_seeder_tidak_menggandakan_bagian_setelah_urutan_atau_tampil_diubah_admin(): void
    {
        $this->seed(DatabaseSeeder::class);

        $home = Page::where('key', 'home')->firstOrFail();
        $hero = $home->sections()->where('type', 'hero')->firstOrFail();
        $hero->update(['sort_order' => 9, 'is_visible' => false]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(17, PageSection::withTrashed()->count());
        $this->assertSame(1, $home->sections()->where('type', 'hero')->count());
        $this->assertFalse($hero->fresh()->is_visible);
        $this->assertSame(9, $hero->fresh()->sort_order);
    }

    public function test_media_legacy_tersalin_ke_disk_uploads(): void
    {
        $this->seed(DatabaseSeeder::class);

        Storage::disk('uploads')->assertExists('legacy/logo-white.png');
        Storage::disk('uploads')->assertExists('legacy/card-t3.png');
        Storage::disk('uploads')->assertExists('legacy/mitra-esdm.svg');
        Storage::disk('uploads')->assertExists('legacy/whatsapp-audio-2025-12-08-at-20.32.09.mpeg');

        $this->assertSame('legacy/logo-white.png', Setting::get('logo_path'));
        $this->assertStringStartsWith('legacy/', Setting::get('audio_path'));

        // media di dalam data JSON bersarang ikut diganti
        $hero = Page::where('key', 'home')->firstOrFail()->sections()->where('type', 'hero')->firstOrFail();
        $this->assertSame('legacy/bg1.jpeg', $hero->data['slides'][0]['media']);
        $this->assertSame('legacy/bg.mp4.mp4', $hero->data['slides'][2]['media']);
    }

    public function test_isi_penting_sesuai_legacy(): void
    {
        $this->seed(DatabaseSeeder::class);

        app()->setLocale('id');

        $this->assertSame('628151884883', Setting::get('whatsapp_number'));
        $this->assertSame('Solusi Rekayasa Air & Limbah Dengan Teknologi Berkelanjutan.', Setting::text('footer_tagline'));

        app()->setLocale('en');
        $this->assertSame('Water & Wastewater Engineering Solutions With Sustainable Technology.', Setting::text('footer_tagline'));

        app()->setLocale('id');

        $manajemen = Page::where('key', 'management')->firstOrFail();
        $this->assertSame('manajemen', $manajemen->slug);
        $this->assertSame('Muhammad Khaliq Mantiri', PersonPlacement::where('group', 'management')->orderBy('sort_order')->first()->person->name);

        $perizinan = Service::where('slug', 'perizinan')->firstOrFail();
        $this->assertCount(3, $perizinan->features);
        $this->assertFalse($perizinan->show_in_footer);
        $this->assertTrue(Service::where('slug', 'instalasi-wtp-stp-wwtp')->firstOrFail()->show_in_footer);

        $swro = Portfolio::where('slug', 'instalasi-swro')->firstOrFail();
        $this->assertSame('Instalasi SWRO', $swro->t('title'));
        $this->assertCount(4, $swro->images);

        $this->assertSame(2, Post::published()->count());
        $this->assertSame('Artikel & Pembahasan Holistik', Post::where('slug', 'artikel-pembahasan-holistik')->firstOrFail()->t('title'));

        $header = MenuItem::where('location', 'header')->whereNull('parent_id')->orderBy('sort_order')->get();
        $this->assertCount(7, $header);
        $this->assertSame('Manajemen', $header[2]->t('label'));
        $this->assertCount(2, $header[2]->children);
        $this->assertSame(4, MenuItem::where('location', 'footer')->count());
    }

    public function test_nama_file_media_aman_dan_tetap(): void
    {
        $this->assertSame('legacy/ignatius.png', LegacyMedia::targetName('Images/Ignatius .png'));
        $this->assertSame('legacy/9.png', LegacyMedia::targetName('Images/9.PNG'));
        $this->assertSame('legacy/card-t3.png', LegacyMedia::targetName('Images/Card/t3.png'));
        $this->assertSame('legacy/mitra-octa-mitra.jpeg', LegacyMedia::targetName('Images/mitra/octa mitra.jpeg'));
        $this->assertSame('legacy/bg.mp4.mp4', LegacyMedia::targetName('Images/bg.mp4.mp4'));
    }
}
