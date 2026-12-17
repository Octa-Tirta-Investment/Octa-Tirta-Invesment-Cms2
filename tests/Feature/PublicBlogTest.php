<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\PostSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicBlogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');

        Setting::factory()->create(['key' => 'company_name', 'value' => ['id' => 'PT. OCTA TIRTA INVESTMENT', 'en' => 'PT. OCTA TIRTA INVESTMENT']]);
        Setting::factory()->create(['key' => 'copyright_text', 'value' => ['id' => '© 2025 PT. Octa Tirta Investment • All Rights Reserved', 'en' => '© 2025 PT. Octa Tirta Investment • All Rights Reserved']]);

        $home = Page::factory()->create(['key' => 'home', 'slug' => 'beranda']);
        PageSection::factory()->create(['page_id' => $home->id, 'type' => 'certified_people']);

        $blog = Page::factory()->create([
            'key' => 'blog',
            'slug' => 'blog',
            'title' => ['id' => 'Blog&Artikel', 'en' => 'Blog&Articles'],
            'meta_title' => [
                'id' => 'Blog & Artikel • PT. Octa Tirta Investment',
                'en' => 'Blog & Articles • PT. Octa Tirta Investment',
            ],
        ]);

        PageSection::factory()->create([
            'page_id' => $blog->id,
            'type' => 'post_list',
            'sort_order' => 1,
            'eyebrow' => ['id' => 'BLOG & ARTIKEL', 'en' => 'BLOG & ARTICLES'],
            'heading' => ['id' => 'Artikel & Pembahasan Holistik', 'en' => 'Articles & Holistic Discussions'],
        ]);

        PageSection::factory()->create([
            'page_id' => $blog->id,
            'type' => 'founder_cards',
            'sort_order' => 2,
            'data' => [
                'items' => [
                    [
                        'name' => 'Ir. Wisnu Salman',
                        'position' => ['id' => 'Co-Founder', 'en' => 'Co-Founder'],
                        'media' => 'legacy/co-founder.jpeg',
                        'paragraphs' => [
                            ['id' => 'Air bersih adalah hak dasar bagi setiap makhluk hidup di Bumi.', 'en' => 'Clean water is a basic right for every living creature on Earth.'],
                        ],
                    ],
                ],
            ],
        ]);
    }

    /**
     * Bikin tulisan singkat untuk tes.
     *
     * @param  array<string, mixed>  $ganti
     */
    private function tulis(array $ganti = []): Post
    {
        static $nomor = 0;
        $nomor++;

        $judul = $ganti['judul'] ?? "Tulisan Uji {$nomor}";
        unset($ganti['judul']);

        return Post::factory()->create(array_merge([
            'slug' => 'tulisan-uji-'.$nomor,
            'title' => ['id' => $judul, 'en' => $judul.' (EN)'],
            'content' => ['id' => '<p>Isi '.$judul.'.</p>', 'en' => '<p>Body of '.$judul.'.</p>'],
            'status' => Post::STATUS_PUBLISHED,
            'published_at' => now()->subDays($nomor),
        ], $ganti));
    }

    /**
     * Jumlah pada tab Semua / Artikel / Blog.
     *
     * @return array<int, int>
     */
    private function jumlahTab(string $html): array
    {
        preg_match_all('/blog-tab-count">(\d+)</', $html, $cocok);

        return array_map('intval', $cocok[1]);
    }

    private function jumlahKartu(string $html): int
    {
        return substr_count($html, '<article class="blog-card');
    }

    /**
     * Ambil HTML isi tulisan (bagian <article class="post-isi">) dari halaman detail.
     */
    private function isiArtikel(string $html): string
    {
        preg_match('/<article class="post-isi[^"]*">(.*?)<\/article>/s', $html, $cocok);

        return $cocok[1] ?? '';
    }

    private function rapatkan(string $teks): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $teks));
    }

    public function test_halaman_blog_menampilkan_judul_dari_database_dan_hanya_tulisan_terbit(): void
    {
        $terbit = $this->tulis(['judul' => 'Tulisan Sudah Terbit']);
        $draf = $this->tulis(['judul' => 'Tulisan Masih Draf', 'status' => Post::STATUS_DRAFT, 'published_at' => null]);
        $jadwal = $this->tulis(['judul' => 'Tulisan Dijadwalkan', 'published_at' => now()->addDay()]);

        $html = $this->get('/blog')
            ->assertOk()
            ->assertSee('BLOG & ARTIKEL')
            ->assertSee('Artikel & Pembahasan Holistik')
            ->assertSee('Tulisan Sudah Terbit')
            ->assertDontSee('Tulisan Masih Draf')
            ->assertDontSee('Tulisan Dijadwalkan')
            ->getContent();

        $this->assertSame(1, $this->jumlahKartu($html));
        // Tab Semua / Artikel / Blog hanya menghitung tulisan terbit.
        $this->assertSame([1, 1, 0], $this->jumlahTab($html));

        $this->assertTrue($terbit->isPublished());
        $this->assertTrue($draf->isDraft());
        $this->assertTrue($jadwal->isScheduled());
    }

    public function test_draf_dan_tulisan_terjadwal_tidak_bisa_dibuka_lewat_url_langsung(): void
    {
        $terbit = $this->tulis();
        $draf = $this->tulis(['status' => Post::STATUS_DRAFT, 'published_at' => null]);
        $jadwal = $this->tulis(['published_at' => now()->addDay()]);

        $this->get('/blog/'.$terbit->slug)->assertOk();

        $this->get('/blog/'.$draf->slug)->assertNotFound();
        $this->get('/blog/'.$jadwal->slug)->assertNotFound();

        $this->get('/en/blog/'.$draf->slug)->assertNotFound();
        $this->get('/en/blog/'.$jadwal->slug)->assertNotFound();
    }

    public function test_draf_dan_tulisan_terjadwal_tidak_muncul_di_pencarian_maupun_filter(): void
    {
        $this->tulis(['judul' => 'Kandungan Mineral Alami']);
        $this->tulis(['judul' => 'Rahasia Air Zamzam', 'status' => Post::STATUS_DRAFT, 'published_at' => null]);
        $this->tulis(['judul' => 'Rahasia Air Terjadwal', 'published_at' => now()->addDay()]);

        // Kata "Rahasia" hanya ada di draf & tulisan terjadwal -> tidak boleh ketemu.
        $this->get('/blog?cari=Rahasia')
            ->assertOk()
            ->assertSee('Tulisan tidak ditemukan')
            ->assertDontSee('Rahasia Air Zamzam')
            ->assertDontSee('Rahasia Air Terjadwal');

        // Pencarian lewat tab & filter kategori juga tidak membocorkan.
        $this->get('/blog?tipe=artikel&cari=Rahasia')
            ->assertOk()
            ->assertDontSee('Rahasia Air Zamzam')
            ->assertDontSee('Rahasia Air Terjadwal');

        // Tulisan terbit tetap ketemu lewat pencarian.
        $this->get('/blog?cari=Mineral')
            ->assertOk()
            ->assertSee('Kandungan Mineral Alami');
    }

    public function test_draf_dan_tulisan_terjadwal_tidak_bocor_lewat_isi_tulisan_di_pencarian(): void
    {
        $this->tulis(['judul' => 'Tulisan Terbit Biasa']);

        $draf = $this->tulis([
            'judul' => 'Judul Biasa Saja',
            'status' => Post::STATUS_DRAFT,
            'published_at' => null,
            'content' => ['id' => '<p>Mengandung kata kunci unik zirkoniumdraf.</p>', 'en' => ''],
        ]);

        $this->assertNotNull($draf);

        $this->get('/blog?cari=zirkoniumdraf')
            ->assertOk()
            ->assertDontSee('Judul Biasa Saja')
            ->assertSee('Tulisan tidak ditemukan');
    }

    public function test_tab_tipe_menyaring_artikel_dan_blog(): void
    {
        $artikel = $this->tulis(['judul' => 'Artikel Air Bersih', 'type' => Post::TYPE_ARTIKEL]);
        $blog = $this->tulis(['judul' => 'Catatan Blog Lapangan', 'type' => Post::TYPE_BLOG]);

        $this->get('/blog')
            ->assertOk()
            ->assertSee('Artikel Air Bersih')
            ->assertSee('Catatan Blog Lapangan');

        $this->get('/blog?tipe=artikel')
            ->assertOk()
            ->assertSee('Artikel Air Bersih')
            ->assertDontSee('Catatan Blog Lapangan');

        $this->get('/blog?tipe=blog')
            ->assertOk()
            ->assertSee('Catatan Blog Lapangan')
            ->assertDontSee('Artikel Air Bersih');

        // Tipe tak dikenal dianggap "Semua".
        $this->get('/blog?tipe=ngawur')
            ->assertOk()
            ->assertSee('Artikel Air Bersih')
            ->assertSee('Catatan Blog Lapangan');
    }

    public function test_filter_kategori_dan_kategori_tak_dikenal(): void
    {
        $air = Category::factory()->create(['name' => ['id' => 'Kesehatan Air', 'en' => 'Water Health'], 'slug' => 'kesehatan-air']);
        $limbah = Category::factory()->create(['name' => ['id' => 'Pengolahan Limbah', 'en' => 'Waste Treatment'], 'slug' => 'pengolahan-limbah']);

        $this->tulis(['judul' => 'Tulisan Kesehatan', 'category_id' => $air->id]);
        $this->tulis(['judul' => 'Tulisan Limbah', 'category_id' => $limbah->id]);

        $this->get('/blog?kategori=kesehatan-air')
            ->assertOk()
            ->assertSee('Kesehatan Air')
            ->assertSee('Tulisan Kesehatan')
            ->assertDontSee('Tulisan Limbah');

        $this->get('/blog?kategori=tidak-ada')
            ->assertOk()
            ->assertSee('Tulisan tidak ditemukan')
            ->assertSee('Hapus filter')
            ->assertDontSee('Tulisan Kesehatan')
            ->assertDontSee('Tulisan Limbah');
    }

    public function test_filter_kategori_dan_tipe_bisa_digabung(): void
    {
        $kategori = Category::factory()->create(['name' => ['id' => 'Kesehatan Air'], 'slug' => 'kesehatan-air']);

        $this->tulis(['judul' => 'Artikel Kesehatan', 'category_id' => $kategori->id, 'type' => Post::TYPE_ARTIKEL]);
        $this->tulis(['judul' => 'Blog Kesehatan', 'category_id' => $kategori->id, 'type' => Post::TYPE_BLOG]);

        $this->get('/blog?kategori=kesehatan-air&tipe=blog')
            ->assertOk()
            ->assertSee('Blog Kesehatan')
            ->assertDontSee('Artikel Kesehatan');
    }

    public function test_paginasi_9_per_halaman_dan_filter_terbawa_ke_halaman_berikutnya(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->tulis(['judul' => "Tulisan Artikel Nomor {$i}"]);
        }

        $halaman1 = $this->get('/blog?tipe=artikel')
            ->assertOk()
            ->assertSee('Halaman 1 dari 2')
            ->assertSee('page=2')
            ->assertSee('tipe=artikel', false)
            ->getContent();

        $this->assertSame(9, $this->jumlahKartu($halaman1));

        $halaman2 = $this->get('/blog?tipe=artikel&page=2')
            ->assertOk()
            ->assertSee('Halaman 2 dari 2')
            ->getContent();

        $this->assertSame(1, $this->jumlahKartu($halaman2));
    }

    public function test_tampilan_kosong_saat_belum_ada_tulisan_terbit(): void
    {
        $this->tulis(['status' => Post::STATUS_DRAFT, 'published_at' => null]);

        $this->get('/blog')
            ->assertOk()
            ->assertSee('Belum ada tulisan')
            ->assertSee('Belum ada tulisan yang terbit. Silakan kembali lagi nanti.')
            ->assertDontSee('Hapus filter');
    }

    public function test_detail_menampilkan_isi_tersanitasi_tanpa_membuang_elemen_editor(): void
    {
        $isi = '<h2>Judul Bagian</h2>'
            .'<p>Paragraf dengan <strong>tebal</strong> dan <em>miring</em>.</p>'
            .'<ul><li>Poin pertama</li><li>Poin kedua</li></ul>'
            .'<ol><li>Langkah satu</li></ol>'
            .'<p><a href="https://contoh.com/air" target="_blank">Tautan luar</a> dan <a href="/hubungi-kami">tautan dalam</a></p>'
            .'<table><thead><tr><th scope="col">Parameter</th><th>Batas</th></tr></thead>'
            .'<tbody><tr><td colspan="2">pH 6,5–8,5</td></tr></tbody></table>'
            .'<img src="/uploads/posts/foto.png" alt="Foto air" width="300">'
            .'<blockquote><p>Kutipan penting</p></blockquote>'
            // Yang harus dibuang:
            .'<script>alert("jahat")</script>'
            .'<p onclick="alert(1)">Paragraf berbahaya</p>'
            .'<a href="javascript:alert(2)">tautan jahat</a>'
            .'<img src="x" onerror="alert(3)">'
            .'<iframe src="https://contoh.com/embed"></iframe>';

        $post = $this->tulis([
            'judul' => 'Kualitas Air Minum',
            'content' => ['id' => $isi, 'en' => '<p>English body.</p>'],
            'author_name' => 'Tim Redaksi',
        ]);

        $html = $this->get('/blog/'.$post->slug)
            ->assertOk()
            ->assertSee('Kualitas Air Minum')
            ->getContent();

        $this->assertStringContainsString('<h2>Judul Bagian</h2>', $html);
        $this->assertStringContainsString('<strong>tebal</strong>', $html);
        $this->assertStringContainsString('<em>miring</em>', $html);
        $this->assertStringContainsString('<ul><li>Poin pertama</li>', $html);
        $this->assertStringContainsString('<ol><li>Langkah satu</li></ol>', $html);
        $this->assertStringContainsString('href="https://contoh.com/air"', $html);
        $this->assertStringContainsString('href="/hubungi-kami"', $html);
        $this->assertStringContainsString('<div class="post-table"><table>', $html);
        $this->assertStringContainsString('<th scope="col">Parameter</th>', $html);
        $this->assertStringContainsString('<td colspan="2">pH 6,5–8,5</td>', $html);
        $this->assertStringContainsString('src="/uploads/posts/foto.png"', $html);
        $this->assertStringContainsString('alt="Foto air"', $html);
        $this->assertStringContainsString('<blockquote><p>Kutipan penting</p></blockquote>', $html);

        // Berbahaya: harus hilang dari isi tulisan.
        $isi = $this->isiArtikel($html);
        $this->assertStringNotContainsString('<script', $isi);
        $this->assertStringNotContainsString('alert("jahat")', $isi);
        $this->assertStringNotContainsString('onclick', $isi);
        $this->assertStringNotContainsString('javascript:', $isi);
        $this->assertStringNotContainsString('onerror', $isi);
        $this->assertStringNotContainsString('<iframe', $isi);
    }

    public function test_detail_menampilkan_tanggal_penulis_kategori_dan_kembali_ke_daftar(): void
    {
        $kategori = Category::factory()->create(['name' => ['id' => 'Kesehatan Air'], 'slug' => 'kesehatan-air']);
        $post = $this->tulis([
            'judul' => 'Tulisan Lengkap',
            'author_name' => 'Tim Redaksi',
            'category_id' => $kategori->id,
            'published_at' => now()->subDays(2),
        ]);

        $this->get('/blog/'.$post->slug)
            ->assertOk()
            ->assertSee('Tim Redaksi')
            ->assertSee('Kesehatan Air')
            ->assertSee('Kembali ke daftar tulisan')
            ->assertSee('kategori=kesehatan-air', false)
            ->assertSee($post->publishedDateLabel());
    }

    public function test_meta_seo_detail_memakai_isian_admin_dan_og_tags(): void
    {
        $post = $this->tulis([
            'judul' => 'Judul Asli',
            'meta_title' => ['id' => 'Meta Judul Khusus', 'en' => 'Special Meta Title'],
            'meta_description' => ['id' => 'Meta deskripsi khusus untuk Google.', 'en' => 'Special meta description for Google.'],
            'cover_path' => 'posts/sampul.png',
        ]);

        $this->get('/blog/'.$post->slug)
            ->assertOk()
            ->assertSee('<title>Meta Judul Khusus</title>', false)
            ->assertSee('<meta name="description" content="Meta deskripsi khusus untuk Google.">', false)
            ->assertSee('<link rel="canonical" href="'.$post->url().'">', false)
            ->assertSee('<meta property="og:title" content="Meta Judul Khusus">', false)
            ->assertSee('<meta property="og:description" content="Meta deskripsi khusus untuk Google.">', false)
            ->assertSee('property="og:image"', false)
            ->assertDontSee('noindex', false);

        $this->get('/en/blog/'.$post->slug)
            ->assertOk()
            ->assertSee('<title>Special Meta Title</title>', false)
            ->assertSee('content="Special meta description for Google."', false);
    }

    public function test_meta_seo_detail_memakai_judul_dan_ringkasan_kalau_isian_admin_kosong(): void
    {
        $post = $this->tulis([
            'judul' => 'Judul Tanpa Meta',
            'excerpt' => ['id' => 'Ringkasan dari admin.', 'en' => 'Excerpt from admin.'],
            'meta_title' => null,
            'meta_description' => null,
        ]);

        $this->get('/blog/'.$post->slug)
            ->assertOk()
            ->assertSee('<title>Judul Tanpa Meta • PT. OCTA TIRTA INVESTMENT</title>', false)
            ->assertSee('<meta name="description" content="Ringkasan dari admin.">', false);

        // Ringkasan kosong -> deskripsi diambil dari awal isi tanpa tag.
        $tanpaRingkasan = $this->tulis([
            'judul' => 'Tanpa Ringkasan',
            'excerpt' => null,
            'content' => ['id' => '<p>Kalimat pembuka yang diambil otomatis untuk meta deskripsi.</p>', 'en' => ''],
        ]);

        $this->get('/blog/'.$tanpaRingkasan->slug)
            ->assertOk()
            ->assertSee('<meta name="description" content="Kalimat pembuka yang diambil otomatis untuk meta deskripsi.">', false);
    }

    public function test_artikel_terkait_maksimal_3_utamakan_kategori_sama_tanpa_draf_dan_terjadwal(): void
    {
        $kategori = Category::factory()->create(['slug' => 'kesehatan-air']);
        $kategoriLain = Category::factory()->create(['slug' => 'lain']);

        $utama = $this->tulis(['judul' => 'Utama', 'category_id' => $kategori->id]);

        $satuKategori = $this->tulis([
            'judul' => 'Terkait Satu Kategori',
            'category_id' => $kategori->id,
            'published_at' => now()->subDays(10),
        ]);
        $lainLama = $this->tulis(['judul' => 'Lain Lama', 'category_id' => $kategoriLain->id, 'published_at' => now()->subDays(20)]);
        $lainBaru = $this->tulis(['judul' => 'Lain Baru', 'category_id' => $kategoriLain->id, 'published_at' => now()->subDays(15)]);
        $this->tulis(['judul' => 'Lain Paling Baru', 'category_id' => $kategoriLain->id, 'published_at' => now()->subDays(12)]);

        // Yang belum terbit tidak boleh ikut meski kategorinya sama.
        $this->tulis(['judul' => 'Draf Kategori Sama', 'category_id' => $kategori->id, 'status' => Post::STATUS_DRAFT, 'published_at' => null]);
        $this->tulis(['judul' => 'Jadwal Kategori Sama', 'category_id' => $kategori->id, 'published_at' => now()->addDay()]);

        $html = $this->get('/blog/'.$utama->slug)
            ->assertOk()
            ->assertSee('Artikel terkait')
            ->assertSee('Terkait Satu Kategori')
            ->assertDontSee('Draf Kategori Sama')
            ->assertDontSee('Jadwal Kategori Sama')
            ->assertDontSee('Lain Lama')
            ->getContent();

        $this->assertSame(3, $this->jumlahKartu($html));

        // Kategori sama tampil paling dulu.
        $this->assertMatchesRegularExpression('/Terkait Satu Kategori.*Lain Paling Baru.*Lain Baru/s', $html);

        $this->assertNotNull($satuKategori);
    }

    public function test_pratinjau_hanya_untuk_admin_yang_login(): void
    {
        $draf = $this->tulis([
            'judul' => 'Draf Pratinjau',
            'status' => Post::STATUS_DRAFT,
            'published_at' => null,
            'content' => ['id' => '<p>Isi rahasia draf.</p>', 'en' => '<p>Secret draft body.</p>'],
        ]);
        $jadwal = $this->tulis(['judul' => 'Jadwal Pratinjau', 'published_at' => now()->addDay()]);
        $terbit = $this->tulis(['judul' => 'Terbit Pratinjau']);

        // Tamu (belum login) -> 404.
        $this->get('/blog/'.$draf->slug.'/pratinjau')->assertNotFound();
        $this->get('/blog/'.$jadwal->slug.'/pratinjau')->assertNotFound();
        $this->get('/en/blog/'.$draf->slug.'/pratinjau')->assertNotFound();

        // Akun nonaktif -> 404.
        $nonaktif = User::factory()->inactive()->create();
        $this->actingAs($nonaktif)->get('/blog/'.$draf->slug.'/pratinjau')->assertNotFound();

        // Admin yang login -> boleh melihat draf, tulisan terjadwal, dan tulisan terbit.
        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin);

        $this->get('/blog/'.$draf->slug.'/pratinjau')
            ->assertOk()
            ->assertSee('Pratinjau')
            ->assertSee('Tulisan ini belum terbit; hanya admin yang sedang login yang bisa melihatnya.')
            ->assertSee('Draf Pratinjau')
            ->assertSee('<p>Isi rahasia draf.</p>', false)
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertSee('admin/artikel/'.$draf->id.'/edit', false);

        $this->get('/blog/'.$jadwal->slug.'/pratinjau')->assertOk()->assertSee('Terjadwal');
        $this->get('/blog/'.$terbit->slug.'/pratinjau')->assertOk()->assertSee('Terbit Pratinjau');

        // Editor (bukan Super Admin) juga admin panel -> boleh.
        $editor = User::factory()->create(['role' => User::ROLE_EDITOR, 'is_active' => true]);
        $this->actingAs($editor)->get('/en/blog/'.$draf->slug.'/pratinjau')
            ->assertOk()
            ->assertSee('Secret draft body.', false);

        // Halaman detail biasa tetap 404 untuk draf walau admin sedang login.
        $this->actingAs($admin)->get('/blog/'.$draf->slug)->assertNotFound();
    }

    public function test_artikel_lama_pindah_ke_halaman_detail_dengan_gambar_dan_paragraf_utuh(): void
    {
        $this->seed(PostSeeder::class);

        $data = json_decode((string) file_get_contents(database_path('seeders/data/posts.json')), true);
        $pertama = collect($data)->firstWhere('slug', 'artikel-pembahasan-holistik');
        $kedua = collect($data)->firstWhere('slug', 'bahaya-timbal-dan-klorin-dalam-air');
        $this->assertNotNull($pertama);
        $this->assertNotNull($kedua);

        // /blog berisi kartu daftar, bukan isi penuh artikel lagi.
        $daftar = $this->get('/blog')
            ->assertOk()
            ->assertSee('Artikel &amp; Pembahasan Holistik', false)
            ->assertSee('Bahaya Timbal &amp; Klorin dalam Air terhadap Kesehatan', false)
            ->getContent();

        $this->assertSame(2, $this->jumlahKartu($daftar));
        $this->assertStringNotContainsString('Hidroterapi telah diabaikan oleh pengobatan era modern', $daftar);

        // Detail artikel pertama: gambar sampul + 10 paragraf utuh, kata demi kata.
        $html = $this->get('/blog/artikel-pembahasan-holistik')
            ->assertOk()
            ->assertSee('Artikel &amp; Pembahasan Holistik', false)
            ->assertSee('uploads/legacy/obat.jpg', false)
            ->getContent();

        $isi = $this->isiArtikel($html);
        $this->assertSame(10, substr_count($isi, '<p>'));
        $this->assertSame(
            $this->rapatkan(html_entity_decode(strip_tags($pertama['content']['id']), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
            $this->rapatkan(html_entity_decode(strip_tags($isi), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
        );

        // Artikel kedua: judul, gambar, dan 3 paragraf utuh.
        $html2 = $this->get('/blog/bahaya-timbal-dan-klorin-dalam-air')
            ->assertOk()
            ->assertSee('Bahaya Timbal &amp; Klorin dalam Air terhadap Kesehatan', false)
            ->assertSee('uploads/legacy/timbal.jpeg', false)
            ->getContent();

        $isi2 = $this->isiArtikel($html2);
        $this->assertSame(3, substr_count($isi2, '<p>'));
        $this->assertSame(
            $this->rapatkan(html_entity_decode(strip_tags($kedua['content']['id']), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
            $this->rapatkan(html_entity_decode(strip_tags($isi2), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
        );

        // Versi Inggris juga memakai isi bahasa Inggris yang sama seperti website lama.
        $this->get('/en/blog/artikel-pembahasan-holistik')
            ->assertOk()
            ->assertSee('Holistic Medicine in the International world', false);
    }

    public function test_bagian_co_founders_tetap_tampil_di_blog(): void
    {
        $this->get('/blog')
            ->assertOk()
            ->assertSee('Ir. Wisnu Salman')
            ->assertSee('Air bersih adalah hak dasar bagi setiap makhluk hidup di Bumi.');
    }

    public function test_versi_inggris_blog_dan_label_bahasa_inggris(): void
    {
        $post = $this->tulis([
            'judul' => 'Water Quality Matters',
            'title' => ['id' => 'Kualitas Air Penting', 'en' => 'Water Quality Matters'],
            'content' => ['id' => '<p>Isi Indonesia.</p>', 'en' => '<p>English content here.</p>'],
        ]);

        $this->get('/en/blog')
            ->assertOk()
            ->assertSee('BLOG & ARTICLES')
            ->assertSee('Articles &amp; Holistic Discussions', false)
            ->assertSee('Water Quality Matters')
            ->assertSee('All')
            ->assertSee('Search posts…');

        $this->get('/en/blog/'.$post->slug)
            ->assertOk()
            ->assertSee('Water Quality Matters')
            ->assertSee('English content here.', false)
            ->assertDontSee('Isi Indonesia.');
    }

    public function test_ringkasan_otomatis_dipotong_di_batas_kata(): void
    {
        $post = Post::factory()->create([
            'excerpt' => null,
            'content' => ['id' => '<p>Kata pertama kedua ketiga keempat kelima.</p>', 'en' => ''],
        ]);

        $this->assertSame('Kata pertama kedua…', $post->excerptText(20));
    }

    public function test_url_blog_html_lama_dialihkan_ke_blog(): void
    {
        $this->get('/blog.html')->assertStatus(301)->assertRedirect('/blog');
    }
}
