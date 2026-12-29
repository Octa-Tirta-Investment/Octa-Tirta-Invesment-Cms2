<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\PageSection;
use App\Models\Post;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');

        $this->seed(DatabaseSeeder::class);
    }

    protected function halaman(string $key): Page
    {
        return Page::query()->where('key', $key)->firstOrFail();
    }

    public function test_tentang_kami_tampil_dari_database(): void
    {
        $this->get('/tentang-kami')
            ->assertOk()
            ->assertSee('TENTANG KAMI</p>', false)
            ->assertSee('PT. OCTA TIRTA INVESTMENT') // paragraf hero
            ->assertSee('MANAJEMEN</h3>', false)
            ->assertSee('MISI</h3>', false)
            ->assertSee('ETIKA KERJA</h3>', false)
            ->assertSee('INOVASI BERKELANJUTAN</h3>', false)
            ->assertSee('KEBERLANJUTAN LINGKUNGAN</h3>', false)
            ->assertSee('<svg', false); // ikon kartu
    }

    public function test_tentang_kami_versi_inggris(): void
    {
        $page = $this->halaman('about');
        $hero = $page->sections()->firstOrFail();
        $hero->update(['body' => [
            ['id' => 'Paragraf Indonesia.', 'en' => 'English paragraph.'],
        ]]);

        $this->get('/en/tentang-kami')
            ->assertOk()
            ->assertSee('ABOUT US</p>', false)
            ->assertSee('English paragraph.')
            ->assertDontSee('Paragraf Indonesia.');
    }

    public function test_perubahan_judul_dan_paragraf_tentang_kami_langsung_tampil(): void
    {
        $page = $this->halaman('about');
        $hero = $page->sections()->firstOrFail();

        $hero->update([
            'heading' => ['id' => 'Judul Baru Tentang', 'en' => 'New About Title'],
            'body' => [
                ['id' => 'Paragraf baru satu.', 'en' => 'New first paragraph.'],
                ['id' => 'Paragraf baru dua.', 'en' => 'New second paragraph.'],
            ],
        ]);

        $this->get('/tentang-kami')
            ->assertOk()
            ->assertSee('Judul Baru Tentang')
            ->assertDontSee('Cakrawala')
            ->assertSee('Paragraf baru satu.')
            ->assertSee('Paragraf baru dua.');
    }

    public function test_bagian_tentang_kami_yang_disembunyikan_tidak_tampil(): void
    {
        $page = $this->halaman('about');
        $kartu = $page->sections()->where('sort_order', 2)->firstOrFail();
        $kartu->update(['is_visible' => false]);

        $this->get('/tentang-kami')
            ->assertOk()
            ->assertSee('TENTANG KAMI</p>', false)
            ->assertDontSee('MANAJEMEN</h3>', false);
    }

    public function test_halaman_buatan_admin_tampil(): void
    {
        $page = Page::factory()->create([
            'slug' => 'karier',
            'title' => ['id' => 'Karier', 'en' => 'Careers'],
            'meta_title' => ['id' => 'Karier di Octa Tirta', 'en' => 'Careers at Octa Tirta'],
            'meta_description' => ['id' => 'Lowongan kerja Octa Tirta.', 'en' => 'Octa Tirta job vacancies.'],
            'is_published' => true,
        ]);

        PageSection::query()->create([
            'page_id' => $page->id,
            'type' => PageSection::TYPE_RICH_TEXT,
            'is_visible' => true,
            'eyebrow' => ['id' => 'KARIER', 'en' => 'CAREERS'],
            'heading' => ['id' => 'Bergabung Bersama Kami', 'en' => 'Join Our Team'],
            'body' => [
                ['id' => 'Kami membuka lowongan.', 'en' => 'We are hiring.'],
                ['id' => 'Kirim lamaran Anda.', 'en' => 'Send your application.'],
            ],
        ]);

        PageSection::query()->create([
            'page_id' => $page->id,
            'type' => PageSection::TYPE_TEXT_IMAGE,
            'is_visible' => true,
            'eyebrow' => ['id' => 'BUDAYA', 'en' => 'CULTURE'],
            'heading' => ['id' => 'Budaya Kerja', 'en' => 'Work Culture'],
            'body' => [['id' => 'Kami menghargai kolaborasi.', 'en' => 'We value collaboration.']],
            'media_path' => 'pages/kantor.png',
            'data' => [
                'image_position' => 'kanan',
                'button' => ['label' => ['id' => 'Hubungi Kami', 'en' => 'Contact Us'], 'url' => '/hubungi-kami', 'style' => 'outline'],
            ],
        ]);

        $this->get('/halaman/karier')
            ->assertOk()
            ->assertSee('<title>Karier di Octa Tirta</title>', false)
            ->assertSee('KARIER')
            ->assertSee('Bergabung Bersama Kami')
            ->assertSee('Kami membuka lowongan.')
            ->assertSee('Kirim lamaran Anda.')
            ->assertSee('Budaya Kerja')
            ->assertSee('Kami menghargai kolaborasi.')
            ->assertSee('pages/kantor.png')
            ->assertSee('md:order-2', false) // gambar di kanan
            ->assertSee('Hubungi Kami')
            ->assertSee('href="'.url('/hubungi-kami').'"', false);
    }

    public function test_halaman_buatan_admin_versi_inggris_dan_fallback(): void
    {
        $page = Page::factory()->create([
            'slug' => 'karier',
            'title' => ['id' => 'Karier', 'en' => 'Careers'],
            'is_published' => true,
        ]);

        PageSection::query()->create([
            'page_id' => $page->id,
            'type' => PageSection::TYPE_RICH_TEXT,
            'is_visible' => true,
            'heading' => ['id' => 'Judul Indonesia', 'en' => 'English Heading'],
            'body' => [
                ['id' => 'Paragraf Indonesia.', 'en' => ''], // kosong -> pakai Indonesia
                ['id' => 'Paragraf dua.', 'en' => 'Second paragraph.'],
            ],
        ]);

        $this->get('/en/halaman/karier')
            ->assertOk()
            ->assertSee('Careers')
            ->assertSee('English Heading')
            ->assertSee('Paragraf Indonesia.')
            ->assertSee('Second paragraph.');
    }

    public function test_bagian_tersembunyi_di_halaman_baru_tidak_tampil(): void
    {
        $page = Page::factory()->create([
            'slug' => 'karier',
            'title' => ['id' => 'Karier', 'en' => 'Careers'],
            'is_published' => true,
        ]);

        PageSection::query()->create([
            'page_id' => $page->id,
            'type' => PageSection::TYPE_RICH_TEXT,
            'is_visible' => true,
            'heading' => ['id' => 'Bagian Tampil', 'en' => 'Shown Section'],
            'body' => [['id' => 'Isi tampil.', 'en' => 'Shown content.']],
        ]);
        PageSection::query()->create([
            'page_id' => $page->id,
            'type' => PageSection::TYPE_RICH_TEXT,
            'is_visible' => false,
            'heading' => ['id' => 'Bagian Sembunyi', 'en' => 'Hidden Section'],
            'body' => [['id' => 'Isi sembunyi.', 'en' => 'Hidden content.']],
        ]);

        $this->get('/halaman/karier')
            ->assertOk()
            ->assertSee('Bagian Tampil')
            ->assertDontSee('Bagian Sembunyi')
            ->assertDontSee('Isi sembunyi.');
    }

    public function test_halaman_belum_terbit_terhapus_atau_bawaan_tidak_bisa_dibuka_lewat_halaman(): void
    {
        // Belum terbit -> 404.
        Page::factory()->create([
            'slug' => 'draf',
            'title' => ['id' => 'Draf', 'en' => 'Draft'],
            'is_published' => false,
        ]);
        $this->get('/halaman/draf')->assertNotFound();

        // Masuk sampah -> 404.
        $terhapus = Page::factory()->create([
            'slug' => 'sampah',
            'title' => ['id' => 'Sampah', 'en' => 'Trash'],
            'is_published' => true,
        ]);
        $terhapus->delete();
        $this->get('/halaman/sampah')->assertNotFound();

        // Halaman bawaan (beranda/about) memakai alamatnya sendiri, bukan /halaman/...
        $this->get('/halaman/beranda')->assertNotFound();
        $this->get('/halaman/tentang-kami')->assertNotFound();

        // Slug tidak dikenal -> 404.
        $this->get('/halaman/tidak-ada')->assertNotFound();
    }

    public function test_meta_seo_tampil_di_halaman_website(): void
    {
        $page = $this->halaman('about');
        $page->update([
            'meta_title' => ['id' => 'Tentang Kami • Octa Tirta', 'en' => 'About Us • Octa Tirta'],
            'meta_description' => ['id' => 'Kenali PT. Octa Tirta Investment.', 'en' => 'Get to know PT. Octa Tirta Investment.'],
        ]);

        $this->get('/tentang-kami')
            ->assertOk()
            ->assertSee('<meta name="description" content="Kenali PT. Octa Tirta Investment.">', false)
            ->assertSee('<link rel="canonical" href="'.url('/tentang-kami').'">', false)
            ->assertSee('<meta property="og:type" content="website">', false)
            ->assertSee('<meta property="og:title" content="Tentang Kami • Octa Tirta">', false)
            ->assertSee('<meta property="og:description" content="Kenali PT. Octa Tirta Investment.">', false)
            ->assertSee('<meta property="og:url" content="'.url('/tentang-kami').'">', false);

        $this->get('/en/tentang-kami')
            ->assertOk()
            ->assertSee('<meta property="og:title" content="About Us • Octa Tirta">', false)
            ->assertSee('<link rel="canonical" href="'.url('/en/tentang-kami').'">', false);
    }

    public function test_meta_otomatis_bila_meta_title_dan_deskripsi_kosong(): void
    {
        Page::factory()->create([
            'slug' => 'karier',
            'title' => ['id' => 'Karier', 'en' => 'Careers'],
            'is_published' => true,
        ]);

        $this->get('/halaman/karier')
            ->assertOk()
            ->assertSee('<title>Karier', false)
            ->assertSee('<link rel="canonical" href="'.url('/halaman/karier').'">', false)
            ->assertDontSee('name="description"', false);
    }

    public function test_meta_artikel_tetap_memakai_meta_artikel(): void
    {
        $post = Post::query()->published()->firstOrFail();

        $this->get('/blog/'.$post->slug)
            ->assertOk()
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertSee('<meta property="og:url" content="'.$post->url().'">', false);
    }

    public function test_urutan_bagian_beranda_mengikuti_sort_order_admin(): void
    {
        $home = $this->halaman('home');

        // Mitra digeser ke paling atas.
        $home->sections()->where('type', 'partners')->update(['sort_order' => 0]);

        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder(['id="mitra"', 'id="beranda"', 'id="portofolio"'], false);

        // Hero dipindah ke bawah Teks.
        $home->sections()->where('type', 'hero')->update(['sort_order' => 3]);
        $home->sections()->where('type', 'rich_text')->update(['sort_order' => 1]);

        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder(['id="mitra"', 'id="portofolio"', 'id="beranda"'], false);
    }

    public function test_bagian_kembar_lama_tidak_ikut_tampil_di_beranda(): void
    {
        $home = $this->halaman('home');
        $hero = $home->sections()->where('type', 'hero')->firstOrFail();

        DB::table('page_sections')->insert([
            'page_id' => $home->id,
            'type' => 'hero',
            'heading' => json_encode(['id' => 'Hero Kembar Lama', 'en' => 'Old Twin Hero']),
            'is_visible' => true,
            'sort_order' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee($hero->t('heading', 'id'))
            ->assertDontSee('Hero Kembar Lama');

        // Bagian kembar juga tidak menutupi bagian lain yang sah.
        $this->get('/')
            ->assertOk()
            ->assertSee('id="portofolio"', false)
            ->assertSee('id="mitra"', false);
    }
}
