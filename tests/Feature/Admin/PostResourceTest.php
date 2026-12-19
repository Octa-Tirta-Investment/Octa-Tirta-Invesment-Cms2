<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Support\ImageUpload;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PostResourceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');

        $this->admin = User::factory()->superAdmin()->create();
        $this->actingAs($this->admin);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    /**
     * Isian dasar form tulisan: draf dengan judul & isi dwibahasa.
     *
     * @param  array<string, mixed>  $ganti
     * @return array<string, mixed>
     */
    private function isian(array $ganti = []): array
    {
        return array_merge([
            'title' => ['id' => 'Manfaat Air Bersih', 'en' => 'Clean Water Benefits'],
            'type' => Post::TYPE_ARTIKEL,
            'excerpt' => ['id' => 'Ringkasan singkat.', 'en' => 'Short summary.'],
            'content' => [
                'id' => '<h2>Judul Bagian</h2><p>Isi artikel <strong>tebal</strong>.</p><ul><li>Poin satu</li></ul>',
                'en' => '<h2>Section Title</h2><p>Article body.</p>',
            ],
            'author_name' => 'Tim Redaksi',
            'status' => Post::STATUS_DRAFT,
        ], $ganti);
    }

    public function test_halaman_daftar_tulisan_bisa_dibuka_admin(): void
    {
        Post::factory()->create(['title' => ['id' => 'Artikel Uji Daftar', 'en' => null], 'slug' => 'artikel-uji-daftar']);

        $this->get('/admin/artikel')
            ->assertOk()
            ->assertSee('Artikel & Blog')
            ->assertSee('Artikel Uji Daftar');
    }

    public function test_admin_bisa_menambah_draf_dengan_slug_otomatis_dan_dua_bahasa(): void
    {
        Livewire::test(CreatePost::class)
            ->fillForm($this->isian())
            ->call('create')
            ->assertHasNoFormErrors();

        $post = Post::where('slug', 'manfaat-air-bersih')->first();
        $this->assertNotNull($post);

        $this->assertSame(Post::STATUS_DRAFT, $post->status);
        $this->assertNull($post->published_at);
        $this->assertSame(Post::TYPE_ARTIKEL, $post->type);
        $this->assertSame('Manfaat Air Bersih', $post->t('title', 'id'));
        $this->assertSame('Clean Water Benefits', $post->t('title', 'en'));
        $this->assertSame('Ringkasan singkat.', $post->t('excerpt', 'id'));
        $this->assertStringContainsString('<h2>Judul Bagian</h2>', $post->t('content', 'id'));
        $this->assertStringContainsString('<h2>Section Title</h2>', $post->t('content', 'en'));
        $this->assertSame('Tim Redaksi', $post->author_name);
        $this->assertSame($this->admin->id, $post->created_by);
        $this->assertSame($this->admin->id, $post->updated_by);
    }

    public function test_slug_otomatis_menjadi_unik_kalau_judul_sama(): void
    {
        Post::factory()->create(['slug' => 'manfaat-air-bersih']);

        Livewire::test(CreatePost::class)
            ->fillForm($this->isian())
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('posts', ['slug' => 'manfaat-air-bersih-2']);
    }

    public function test_slug_bisa_diedit_manual(): void
    {
        Livewire::test(CreatePost::class)
            ->fillForm($this->isian(['slug' => 'air-bersih-untuk-semua']))
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('posts', ['slug' => 'air-bersih-untuk-semua']);
    }

    public function test_slug_otomatis_tidak_boleh_kembar_saat_diedit_manual(): void
    {
        Post::factory()->create(['slug' => 'manfaat-air-bersih']);

        Livewire::test(CreatePost::class)
            ->fillForm($this->isian(['slug' => 'manfaat-air-bersih']))
            ->call('create')
            ->assertHasFormErrors(['slug' => 'unique']);
    }

    public function test_slug_draf_ikut_berubah_saat_judul_diubah(): void
    {
        Livewire::test(CreatePost::class)
            ->fillForm($this->isian())
            ->call('create')
            ->assertHasNoFormErrors();

        $post = Post::where('slug', 'manfaat-air-bersih')->firstOrFail();

        Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
            ->fillForm(['title' => ['id' => 'Judul Baru Untuk Draf']])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('judul-baru-untuk-draf', $post->fresh()->slug);
    }

    public function test_slug_tidak_berubah_sendiri_setelah_terbit(): void
    {
        Livewire::test(CreatePost::class)
            ->fillForm($this->isian(['status' => Post::STATUS_PUBLISHED]))
            ->call('create')
            ->assertHasNoFormErrors();

        $post = Post::where('slug', 'manfaat-air-bersih')->firstOrFail();
        $this->assertTrue($post->isPublished());

        Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
            ->fillForm(['title' => ['id' => 'Judul Diganti Setelah Terbit']])
            ->call('save')
            ->assertHasNoFormErrors();

        $post->refresh();
        $this->assertSame('Judul Diganti Setelah Terbit', $post->t('title', 'id'));
        $this->assertSame('manfaat-air-bersih', $post->slug);
    }

    public function test_slug_tulisan_terbit_masih_bisa_diganti_manual(): void
    {
        $post = Post::factory()->published()->create(['slug' => 'slug-lama']);

        Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
            ->fillForm(['slug' => 'slug-baru-pilihan-admin'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('slug-baru-pilihan-admin', $post->fresh()->slug);
    }

    public function test_terbit_tanpa_tanggal_terisi_otomatis(): void
    {
        Livewire::test(CreatePost::class)
            ->fillForm($this->isian(['status' => Post::STATUS_PUBLISHED]))
            ->call('create')
            ->assertHasNoFormErrors();

        $post = Post::where('slug', 'manfaat-air-bersih')->firstOrFail();
        $this->assertNotNull($post->published_at);
        $this->assertTrue($post->isPublished());
        $this->assertSame('Terbit', $post->statusLabel());
    }

    public function test_tulisan_bisa_dijadwalkan_terbit_di_masa_depan(): void
    {
        $besok = now()->addDay()->startOfMinute();

        Livewire::test(CreatePost::class)
            ->fillForm($this->isian([
                'status' => Post::STATUS_PUBLISHED,
                'published_at' => $besok->format('Y-m-d H:i:s'),
            ]))
            ->call('create')
            ->assertHasNoFormErrors();

        $post = Post::where('slug', 'manfaat-air-bersih')->firstOrFail();
        $this->assertTrue($post->isScheduled());
        $this->assertSame('Terjadwal', $post->statusLabel());
        $this->assertSame(0, Post::query()->published()->count());
    }

    public function test_judul_indonesia_wajib_diisi(): void
    {
        Livewire::test(CreatePost::class)
            ->fillForm($this->isian(['title' => ['id' => '', 'en' => 'Only English']]))
            ->call('create')
            ->assertHasFormErrors(['title.id' => 'required']);
    }

    public function test_format_slug_dan_tipe_divalidasi(): void
    {
        Livewire::test(CreatePost::class)
            ->fillForm($this->isian(['slug' => 'Slug Dengan Spasi!']))
            ->call('create')
            ->assertHasFormErrors(['slug' => 'regex']);

        Livewire::test(CreatePost::class)
            ->fillForm($this->isian(['type' => 'ngawur']))
            ->call('create')
            ->assertHasFormErrors(['type']);
    }

    public function test_kategori_bisa_dipilih_dari_daftar_atau_dibuat_baru(): void
    {
        $kategori = Category::factory()->create(['name' => ['id' => 'Kesehatan Air'], 'slug' => 'kesehatan-air']);

        Livewire::test(CreatePost::class)
            ->fillForm($this->isian(['category_id' => $kategori->id]))
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame($kategori->id, Post::where('slug', 'manfaat-air-bersih')->value('category_id'));
    }

    public function test_unggah_sampul_tersimpan_dengan_nama_acak(): void
    {
        Livewire::test(CreatePost::class)
            ->fillForm($this->isian(['cover_path' => UploadedFile::fake()->image('sampul.png', 1200, 675)]))
            ->call('create')
            ->assertHasNoFormErrors();

        $post = Post::where('slug', 'manfaat-air-bersih')->firstOrFail();
        $this->assertNotNull($post->cover_path);
        $this->assertMatchesRegularExpression('#^posts/[A-Za-z0-9]{40}\.png$#', $post->cover_path);
        $this->assertTrue(Storage::disk('uploads')->exists($post->cover_path));
    }

    public function test_sampul_lebih_dari_batas_svg_dan_php_ditolak(): void
    {
        Livewire::test(CreatePost::class)
            ->fillForm($this->isian(['cover_path' => UploadedFile::fake()->image('besar.png')->size(ImageUpload::maxKb() + 512)]))
            ->call('create')
            ->assertHasFormErrors(['cover_path']);

        Livewire::test(CreatePost::class)
            ->fillForm($this->isian(['cover_path' => UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml')]))
            ->call('create')
            ->assertHasFormErrors(['cover_path']);

        Livewire::test(CreatePost::class)
            ->fillForm($this->isian(['cover_path' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php')]))
            ->call('create')
            ->assertHasFormErrors(['cover_path']);

        $this->assertSame(0, Post::count());
    }

    public function test_hapus_tulisan_masuk_sampah_lalu_bisa_dipulihkan(): void
    {
        $post = Post::factory()->published()->create(['slug' => 'akan-dihapus']);

        Livewire::test(ListPosts::class)
            ->callTableAction('delete', $post)
            ->assertHasNoTableActionErrors();

        $this->assertSoftDeleted('posts', ['id' => $post->id]);

        Livewire::test(ListPosts::class)
            ->filterTable('trashed', false)
            ->assertCanSeeTableRecords([$post])
            ->callTableAction('restore', $post);

        $this->assertNull($post->fresh()->deleted_at);
    }

    public function test_filter_tipe_dan_status_di_tabel_admin(): void
    {
        $artikel = Post::factory()->published()->create(['slug' => 'artikel-terbit', 'type' => Post::TYPE_ARTIKEL]);
        $blog = Post::factory()->published()->create(['slug' => 'blog-terbit', 'type' => Post::TYPE_BLOG]);
        $draf = Post::factory()->create(['slug' => 'masih-draf', 'type' => Post::TYPE_ARTIKEL]);
        $jadwal = Post::factory()->create([
            'slug' => 'akan-terbit',
            'status' => Post::STATUS_PUBLISHED,
            'published_at' => now()->addDay(),
        ]);

        Livewire::test(ListPosts::class)
            ->filterTable('type', Post::TYPE_BLOG)
            ->assertCanSeeTableRecords([$blog])
            ->assertCanNotSeeTableRecords([$artikel, $draf, $jadwal]);

        Livewire::test(ListPosts::class)
            ->filterTable('status', Post::STATUS_DRAFT)
            ->assertCanSeeTableRecords([$draf])
            ->assertCanNotSeeTableRecords([$artikel, $blog, $jadwal]);

        Livewire::test(ListPosts::class)
            ->filterTable('status', 'scheduled')
            ->assertCanSeeTableRecords([$jadwal])
            ->assertCanNotSeeTableRecords([$artikel, $blog, $draf]);
    }

    public function test_tabel_menampilkan_label_status_dan_pratinjau(): void
    {
        $draf = Post::factory()->create(['slug' => 'draf-uji', 'title' => ['id' => 'Draf Uji', 'en' => null]]);
        $jadwal = Post::factory()->create([
            'slug' => 'jadwal-uji',
            'title' => ['id' => 'Jadwal Uji', 'en' => null],
            'status' => Post::STATUS_PUBLISHED,
            'published_at' => now()->addDay(),
        ]);

        Livewire::test(ListPosts::class)
            ->assertTableColumnStateSet('status', 'Draf', $draf)
            ->assertTableColumnStateSet('status', 'Terjadwal', $jadwal)
            ->assertTableActionHasUrl('pratinjau', $draf->previewUrl(), $draf);
    }

    public function test_pencarian_tabel_admin_menemukan_judul_indonesia_dan_inggris(): void
    {
        $post = Post::factory()->create([
            'slug' => 'cari-judul',
            'title' => ['id' => 'Kandungan Mineral Air', 'en' => 'Water Mineral Content'],
        ]);
        Post::factory()->create(['slug' => 'lain', 'title' => ['id' => 'Tulisan Lain', 'en' => 'Other Post']]);

        Livewire::test(ListPosts::class)
            ->searchTable('Kandungan Mineral')
            ->assertCanSeeTableRecords([$post])
            ->assertCanNotSeeTableRecords(Post::where('slug', 'lain')->get());
    }
}
