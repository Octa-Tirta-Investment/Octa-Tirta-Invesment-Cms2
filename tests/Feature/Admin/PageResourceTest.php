<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Filament\Resources\Pages\RelationManagers\SectionsRelationManager;
use App\Filament\Support\ImageUpload;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\User;
use Database\Seeders\PageSeeder;
use Database\Seeders\SettingSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class PageResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');

        $this->actingAs(User::factory()->superAdmin()->create());

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->seed([SettingSeeder::class, PageSeeder::class]);
    }

    protected function halaman(string $key): Page
    {
        return Page::query()->where('key', $key)->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function bagian(Page $page, array $data): Testable
    {
        return Livewire::test(SectionsRelationManager::class, [
            'ownerRecord' => $page,
            'pageClass' => EditPage::class,
        ])->mountTableAction('create')
            ->fillForm($data)
            ->callMountedTableAction();
    }

    public function test_halaman_daftar_bisa_dibuka_admin(): void
    {
        $this->get('/admin/halaman')
            ->assertOk()
            ->assertSee('Halaman')
            ->assertSee('Beranda')
            ->assertSee('Tentang Kami')
            ->assertSee('/tentang-kami');

        Livewire::test(ListPages::class)
            ->assertTableColumnStateSet('sections_count', 4, $this->halaman('home'))
            ->assertTableColumnStateSet('sections_count', 6, $this->halaman('about'))
            ->assertTableColumnStateSet('sections_count', 1, $this->halaman('contact'));
    }

    public function test_admin_bisa_membuat_halaman_baru_dengan_meta_dan_langsung_ke_ubah(): void
    {
        Livewire::test(CreatePage::class)
            ->fillForm([
                'title.id' => 'Karier',
                'title.en' => 'Careers',
                'meta_title.id' => 'Karier • PT. Octa Tirta Investment',
                'meta_title.en' => 'Careers • PT. Octa Tirta Investment',
                'meta_description.id' => 'Informasi lowongan kerja di PT. Octa Tirta Investment.',
                'meta_description.en' => 'Job vacancy information at PT. Octa Tirta Investment.',
                'is_published' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect();

        $page = Page::query()->where('slug', 'karier')->firstOrFail();

        $this->assertNull($page->key);
        $this->assertSame('Karier', $page->t('title', 'id'));
        $this->assertSame('Careers', $page->t('title', 'en'));
        $this->assertSame('Karier • PT. Octa Tirta Investment', $page->t('meta_title', 'id'));
        $this->assertSame('Job vacancy information at PT. Octa Tirta Investment.', $page->t('meta_description', 'en'));
        $this->assertTrue($page->is_published);
    }

    public function test_slug_halaman_baru_otomatis_dan_unik(): void
    {
        foreach (['Karier', 'Karier'] as $judul) {
            Livewire::test(CreatePage::class)
                ->fillForm(['title.id' => $judul, 'is_published' => true])
                ->call('create')
                ->assertHasNoFormErrors();
        }

        $slug = Page::query()->whereNull('key')->orderBy('id')->pluck('slug')->all();

        $this->assertSame(['karier', 'karier-2'], $slug);
    }

    public function test_judul_indonesia_wajib_diisi(): void
    {
        Livewire::test(CreatePage::class)
            ->fillForm(['title.id' => '', 'title.en' => 'Careers'])
            ->call('create')
            ->assertHasFormErrors(['title.id']);
    }

    public function test_halaman_bawaan_tidak_bisa_dihapus_dan_slug_terkunci(): void
    {
        $beranda = $this->halaman('home');

        Livewire::test(ListPages::class)->assertTableActionHidden('delete', $beranda);

        Livewire::test(EditPage::class, ['record' => $beranda->getKey()])
            ->fillForm(['title.id' => 'Beranda Baru'])
            ->call('save')
            ->assertHasNoFormErrors();

        $beranda->refresh();

        $this->assertSame('Beranda Baru', $beranda->t('title', 'id'));
        $this->assertSame('beranda', $beranda->slug);
    }

    public function test_halaman_baru_masuk_sampah_lalu_bisa_dipulihkan(): void
    {
        $page = Page::factory()->create(['slug' => 'sementara', 'title' => ['id' => 'Sementara', 'en' => 'Temporary']]);

        Livewire::test(ListPages::class)->callTableAction('delete', $page);
        $this->assertSoftDeleted('pages', ['id' => $page->id]);

        Livewire::test(ListPages::class)->callTableAction('restore', $page->getKey());
        $this->assertNull($page->fresh()->deleted_at);
    }

    public function test_tampilan_sertifikat_bisa_dipilih_digabung_atau_satu_per_kartu(): void
    {
        $home = $this->halaman('home');
        $sertifikat = PageSection::query()
            ->where('page_id', $home->id)
            ->where('type', PageSection::TYPE_CERTIFIED_PEOPLE)
            ->firstOrFail();

        Livewire::test(SectionsRelationManager::class, [
            'ownerRecord' => $home,
            'pageClass' => EditPage::class,
        ])->mountTableAction('edit', $sertifikat)
            ->assertFormFieldVisible('data.cert_layout')
            ->fillForm(['data.cert_layout' => 'satu'])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        $this->assertSame('satu', $sertifikat->fresh()->data['cert_layout'] ?? null);
    }

    public function test_bagian_blok_hanya_menampilkan_isian_yang_relevan(): void
    {
        $page = Page::factory()->create(['slug' => 'karier', 'title' => ['id' => 'Karier', 'en' => 'Careers']]);

        $komponen = Livewire::test(SectionsRelationManager::class, [
            'ownerRecord' => $page,
            'pageClass' => EditPage::class,
        ])->mountTableAction('create');

        $this->assertSame(PageSection::TYPE_RICH_TEXT, $komponen->get('mountedActions.0.data.type'));

        // Pilih blok teks: hanya isian teks yang ada, isian hero/gambar/co-founder tidak.
        $komponen->set('mountedActions.0.data.type', PageSection::TYPE_RICH_TEXT)
            ->assertFormFieldVisible('heading.id')
            ->assertFormFieldVisible('body')
            ->assertFormFieldVisible('data.icon')
            ->assertFormFieldDoesNotExist('data.slides')
            ->assertFormFieldDoesNotExist('data.buttons')
            ->assertFormFieldDoesNotExist('media_path')
            ->assertFormFieldDoesNotExist('data.image_position')
            ->assertFormFieldDoesNotExist('data.cards')
            ->assertFormFieldDoesNotExist('data.items');

        // Ganti ke teks + gambar.
        $komponen->set('mountedActions.0.data.type', PageSection::TYPE_TEXT_IMAGE)
            ->assertFormFieldVisible('heading.id')
            ->assertFormFieldVisible('body')
            ->assertFormFieldVisible('media_path')
            ->assertFormFieldVisible('data.image_position')
            ->assertFormFieldVisible('data.button.url')
            ->assertFormFieldDoesNotExist('data.icon')
            ->assertFormFieldDoesNotExist('data.slides');
    }

    public function test_halaman_baru_bisa_diisi_blok_rich_text_dan_text_image(): void
    {
        $page = Page::factory()->create(['slug' => 'karier', 'title' => ['id' => 'Karier', 'en' => 'Careers']]);

        $this->bagian($page, [
            'type' => PageSection::TYPE_RICH_TEXT,
            'is_visible' => true,
            'eyebrow' => ['id' => 'KARIER', 'en' => 'CAREERS'],
            'heading' => ['id' => 'Bergabung Bersama Kami', 'en' => 'Join Our Team'],
            'body' => [
                ['id' => 'Paragraf pertama.', 'en' => 'First paragraph.'],
                ['id' => 'Paragraf kedua.', 'en' => 'Second paragraph.'],
            ],
            'data' => ['icon' => null],
        ])->assertHasNoTableActionErrors();

        $this->bagian($page, [
            'type' => PageSection::TYPE_TEXT_IMAGE,
            'is_visible' => true,
            'eyebrow' => ['id' => 'BUDAYA', 'en' => 'CULTURE'],
            'heading' => ['id' => 'Budaya Kerja', 'en' => 'Work Culture'],
            'body' => [['id' => 'Kami menghargai kolaborasi.', 'en' => 'We value collaboration.']],
            'media_path' => [UploadedFile::fake()->image('kantor.png', 1200, 675)],
            'data' => [
                'image_position' => 'kanan',
                'button' => ['label' => ['id' => 'Lihat Lowongan', 'en' => 'See Openings'], 'url' => '/halaman/karier', 'style' => 'primary'],
            ],
        ])->assertHasNoTableActionErrors();

        $sections = $page->sections()->get();

        $this->assertCount(2, $sections);
        $this->assertSame([1, 2], $sections->pluck('sort_order')->all());

        $teks = $sections[0];
        $this->assertSame(PageSection::TYPE_RICH_TEXT, $teks->type);
        $this->assertSame('KARIER', $teks->t('eyebrow', 'id'));
        $this->assertSame('Join Our Team', $teks->t('heading', 'en'));
        $this->assertCount(2, $teks->paragraphs());
        $this->assertSame('Second paragraph.', $teks->paragraphs()[1]['en']);

        $gambar = $sections[1];
        $this->assertSame(PageSection::TYPE_TEXT_IMAGE, $gambar->type);
        $this->assertMatchesRegularExpression('#^pages/[A-Za-z0-9]{40}\.png$#', $gambar->media_path);
        Storage::disk('uploads')->assertExists($gambar->media_path);
        $this->assertSame('kanan', $gambar->data['image_position']);
        $this->assertSame('Lihat Lowongan', $gambar->data['button']['label']['id']);
    }

    public function test_jenis_blok_halaman_bawaan_mengikuti_templatnya(): void
    {
        $this->assertSame(['rich_text', 'text_image'], PageSection::allowedTypes(null));
        $this->assertSame(['hero', 'rich_text', 'certified_people', 'partners'], PageSection::allowedTypes('home'));
        $this->assertSame(['contact_cards'], PageSection::allowedTypes('contact'));
    }

    public function test_jenis_blok_tidak_bisa_diubah_saat_edit(): void
    {
        $page = $this->halaman('about');
        $hero = $page->sections()->firstOrFail();

        Livewire::test(SectionsRelationManager::class, [
            'ownerRecord' => $page,
            'pageClass' => EditPage::class,
        ])->mountTableAction('edit', $hero)
            ->assertFormFieldDisabled('type')
            ->fillForm(['heading.id' => 'Judul Baru'])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        $this->assertSame('rich_text', $hero->fresh()->type);
        $this->assertSame('Judul Baru', $hero->fresh()->t('heading', 'id'));
    }

    public function test_hero_menyimpan_slide_gambar_video_dan_tombol(): void
    {
        $home = $this->halaman('home');
        $hero = $home->sections()->where('type', PageSection::TYPE_HERO)->firstOrFail();

        Livewire::test(SectionsRelationManager::class, [
            'ownerRecord' => $home,
            'pageClass' => EditPage::class,
        ])->mountTableAction('edit', $hero)
            ->fillForm([
                'type' => PageSection::TYPE_HERO,
                'is_visible' => true,
                'eyebrow' => ['id' => 'JUDUL KECIL', 'en' => 'SMALL TITLE'],
                'heading' => ['id' => 'Judul Hero Baru', 'en' => 'New Hero Title'],
                'body' => ['id' => 'Deskripsi hero baru', 'en' => 'New hero description'],
                'data' => [
                    'slides' => [
                        ['type' => 'image', 'media' => [UploadedFile::fake()->image('latar.png', 1920, 1080)]],
                        ['type' => 'video', 'media' => [UploadedFile::fake()->create('latar.mp4', 5000, 'video/mp4')]],
                    ],
                    'buttons' => [
                        ['label' => ['id' => 'Lihat Layanan', 'en' => 'View Services'], 'url' => 'layanan.html', 'style' => 'primary'],
                        ['label' => ['id' => 'Hubungi Kami', 'en' => 'Contact Us'], 'url' => 'https://wa.me/628151884883', 'style' => 'outline'],
                    ],
                ],
            ])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        $hero->refresh();

        $this->assertSame('Judul Hero Baru', $hero->t('heading', 'id'));
        $this->assertCount(2, $hero->data['slides']);
        $this->assertMatchesRegularExpression('#^hero/[A-Za-z0-9]{40}\.png$#', $hero->data['slides'][0]['media']);
        $this->assertMatchesRegularExpression('#^hero-video/[A-Za-z0-9]{40}\.mp4$#', $hero->data['slides'][1]['media']);
        Storage::disk('uploads')->assertExists($hero->data['slides'][1]['media']);
        $this->assertSame('layanan.html', $hero->data['buttons'][0]['url']);
        $this->assertSame('outline', $hero->data['buttons'][1]['style']);
    }

    public function test_video_hero_lebih_dari_20mb_atau_bukan_mp4_ditolak(): void
    {
        $home = $this->halaman('home');
        $awal = $home->sections()->where('type', 'hero')->count();

        // Batas sementara Livewire mengikuti batas unggah PHP server; video tetap ditolak oleh aturan form di 20 MB.
        $batasServer = ImageUpload::batasServerKb();
        $this->assertSame(['required', 'file', 'max:'.$batasServer], config('livewire.temporary_file_upload.rules'));
        $this->assertGreaterThan(20480, ImageUpload::maxKb());

        $hero = $home->sections()->where('type', PageSection::TYPE_HERO)->firstOrFail();

        $videoBesar = Livewire::test(SectionsRelationManager::class, [
            'ownerRecord' => $home,
            'pageClass' => EditPage::class,
        ])->mountTableAction('edit', $hero)
            ->fillForm([
                'type' => PageSection::TYPE_HERO,
                'heading' => ['id' => 'Video Besar'],
                'data' => ['slides' => [['type' => 'video', 'media' => [UploadedFile::fake()->create('besar.mp4', 20481, 'video/mp4')]]]],
            ])
            ->callMountedTableAction()
            ->assertHasTableActionErrors();

        $this->assertStringContainsString('20 MB', json_encode($videoBesar->instance()->getErrorBag()->toArray()));
        $this->assertSame($awal, $home->sections()->where('type', 'hero')->count());

        // Berkas bukan MP4 ditolak oleh aturan form (hanya MP4 yang diterima).
        $hasil = Livewire::test(SectionsRelationManager::class, [
            'ownerRecord' => $home,
            'pageClass' => EditPage::class,
        ])->mountTableAction('edit', $hero)
            ->fillForm([
                'type' => PageSection::TYPE_HERO,
                'heading' => ['id' => 'Bukan MP4'],
                'data' => ['slides' => [['type' => 'video', 'media' => [UploadedFile::fake()->create('klip.avi', 500, 'video/x-msvideo')]]]],
            ])
            ->callMountedTableAction()
            ->assertHasTableActionErrors();

        $this->assertStringContainsString('MP4', json_encode($hasil->instance()->getErrorBag()->toArray()));
        $this->assertSame($awal, $home->sections()->where('type', 'hero')->count());
    }

    public function test_tombol_hero_dengan_tautan_tidak_valid_ditolak(): void
    {
        $home = $this->halaman('home');
        $hero = $home->sections()->where('type', PageSection::TYPE_HERO)->firstOrFail();

        Livewire::test(SectionsRelationManager::class, [
            'ownerRecord' => $home,
            'pageClass' => EditPage::class,
        ])->mountTableAction('edit', $hero)
            ->fillForm([
                'type' => PageSection::TYPE_HERO,
                'heading' => ['id' => 'Hero'],
                'data' => [
                    'slides' => [['type' => 'image', 'media' => [UploadedFile::fake()->image('l.png', 1920, 1080)]]],
                    'buttons' => [['label' => ['id' => 'Jahat'], 'url' => 'javascript:alert(1)', 'style' => 'primary']],
                ],
            ])
            ->callMountedTableAction()
            ->assertHasTableActionErrors();
    }

    public function test_urutan_naik_turun_dan_sembunyikan_bagian(): void
    {
        $about = $this->halaman('about');
        $sections = $about->sections()->get();

        $this->assertSame(6, $sections->count());
        $this->assertTrue($sections[0]->canMoveDown());
        $this->assertFalse($sections[0]->canMoveUp());

        Livewire::test(SectionsRelationManager::class, [
            'ownerRecord' => $about,
            'pageClass' => EditPage::class,
        ])
            ->assertTableActionDisabled('naik', $sections[0])
            ->callTableAction('turun', $sections[0]);

        $this->assertSame(2, $sections[0]->fresh()->sort_order);
        $this->assertSame(1, $sections[1]->fresh()->sort_order);

        Livewire::test(SectionsRelationManager::class, [
            'ownerRecord' => $about,
            'pageClass' => EditPage::class,
        ])->callTableAction('naik', $sections[0]);

        $this->assertSame(1, $sections[0]->fresh()->sort_order);

        // Sembunyikan bagian (toggle Tampil) -> tidak tampil di website.
        $this->get('/tentang-kami')->assertOk()->assertSee('MANAJEMEN</h3>', false);
        Livewire::test(SectionsRelationManager::class, [
            'ownerRecord' => $about,
            'pageClass' => EditPage::class,
        ])->call('updateTableColumnState', 'is_visible', (string) $sections[1]->getKey(), false);

        $this->assertFalse($sections[1]->fresh()->is_visible);
        $this->get('/tentang-kami')->assertOk()->assertDontSee('MANAJEMEN</h3>', false);
    }

    public function test_geser_baris_bagian_tersimpan(): void
    {
        $about = $this->halaman('about');
        $sections = $about->sections()->get();
        $ids = $sections->pluck('id')->all();

        Livewire::test(SectionsRelationManager::class, [
            'ownerRecord' => $about,
            'pageClass' => EditPage::class,
        ])->call('reorderTable', array_reverse($ids));

        $this->assertSame(
            array_reverse($ids),
            $about->sections()->pluck('id')->all(),
        );
        $this->assertSame([1, 2, 3, 4, 5, 6], $about->sections()->pluck('sort_order')->all());
    }

    public function test_menghapus_bagian_masuk_sampah_lalu_bisa_dipulihkan(): void
    {
        $about = $this->halaman('about');
        $section = $about->sections()->firstOrFail();

        Livewire::test(SectionsRelationManager::class, [
            'ownerRecord' => $about,
            'pageClass' => EditPage::class,
        ])->callTableAction('delete', $section);

        $this->assertSoftDeleted('page_sections', ['id' => $section->id]);
        $this->get('/tentang-kami')->assertOk()->assertDontSee('TENTANG KAMI</p>', false);

        Livewire::test(SectionsRelationManager::class, [
            'ownerRecord' => $about,
            'pageClass' => EditPage::class,
        ])->filterTable('trashed', false)->callTableAction('restore', $section->getKey());

        $this->assertNull($section->fresh()->deleted_at);
        $this->get('/tentang-kami')->assertOk()->assertSee('TENTANG KAMI</p>', false);
    }

    public function test_halaman_baru_otomatis_dibuatkan_menu_header_lalu_bisa_dimatikan(): void
    {
        Livewire::test(CreatePage::class)
            ->fillForm([
                'title.id' => 'Karier',
                'title.en' => 'Careers',
                'is_published' => true,
                'menu_header' => true,
                'menu_footer' => false,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $page = Page::query()->where('slug', 'karier')->firstOrFail();

        $menu = MenuItem::query()
            ->where('page_id', $page->id)
            ->where('location', MenuItem::LOCATION_HEADER)
            ->first();

        $this->assertNotNull($menu);
        $this->assertSame('Karier', $menu->t('label', 'id'));
        $this->assertTrue($menu->is_visible);
        $this->assertSame(0, MenuItem::query()->where('page_id', $page->id)->where('location', MenuItem::LOCATION_FOOTER)->count());

        // Halaman baru langsung tampil di navigasi atas website.
        $this->get('/')->assertOk()->assertSee('Karier');

        // Matikan centang menu header -> item menu disembunyikan (tidak dihapus).
        Livewire::test(EditPage::class, ['record' => $page->getKey()])
            ->fillForm(['menu_header' => false, 'menu_footer' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertFalse($menu->fresh()->is_visible);

        $footer = MenuItem::query()
            ->where('page_id', $page->id)
            ->where('location', MenuItem::LOCATION_FOOTER)
            ->first();

        $this->assertNotNull($footer);
        $this->assertTrue($footer->is_visible);
    }

    public function test_menu_halaman_belum_terbit_atau_dihapus_tidak_tampil_di_website(): void
    {
        Livewire::test(CreatePage::class)
            ->fillForm([
                'title.id' => 'Program Baru',
                'is_published' => false,
                'menu_header' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $page = Page::query()->where('slug', 'program-baru')->firstOrFail();
        $menu = MenuItem::query()->where('page_id', $page->id)->where('location', MenuItem::LOCATION_HEADER)->firstOrFail();

        $this->assertTrue($menu->is_visible);
        // Halaman belum terbit -> menunya ikut disembunyikan di website.
        $this->get('/')->assertOk()->assertDontSee('Program Baru');

        $page->update(['is_published' => true]);
        $this->get('/')->assertOk()->assertSee('Program Baru');

        $page->delete();
        $this->get('/')->assertOk()->assertDontSee('Program Baru');
    }

    public function test_blok_tunggal_kedua_ditolak_lewat_model_dan_form(): void
    {
        $home = $this->halaman('home');

        // Lewat model: Hero kedua di Beranda ditolak.
        try {
            PageSection::query()->create([
                'page_id' => $home->id,
                'type' => PageSection::TYPE_HERO,
                'heading' => ['id' => 'Hero Kedua', 'en' => 'Second Hero'],
                'is_visible' => true,
            ]);
            $this->fail('Blok Hero kedua seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('type', $e->errors());
        }

        $this->assertSame(1, $home->sections()->where('type', PageSection::TYPE_HERO)->count());

        // Lewat form: kosongkan satu jenis agar tombol Tambah aktif, lalu coba
        // menambahkan Hero yang sudah ada.
        $home->sections()->where('type', PageSection::TYPE_PARTNERS)->forceDelete();

        Livewire::test(SectionsRelationManager::class, [
            'ownerRecord' => $home,
            'pageClass' => EditPage::class,
        ])->mountTableAction('create')
            ->fillForm([
                'type' => PageSection::TYPE_HERO,
                'heading' => ['id' => 'Hero Lewat Form'],
            ])
            ->callMountedTableAction()
            ->assertHasTableActionErrors(['type']);

        $this->assertSame(1, $home->sections()->where('type', PageSection::TYPE_HERO)->count());
    }

    public function test_tombol_tambah_bagian_nonaktif_bila_semua_jenis_sudah_ada(): void
    {
        $home = $this->halaman('home');

        Livewire::test(SectionsRelationManager::class, [
            'ownerRecord' => $home,
            'pageClass' => EditPage::class,
        ])->assertTableActionDisabled('create');

        // Hapus permanen satu jenis -> tombol Tambah aktif lagi.
        $home->sections()->where('type', PageSection::TYPE_PARTNERS)->forceDelete();

        Livewire::test(SectionsRelationManager::class, [
            'ownerRecord' => $home,
            'pageClass' => EditPage::class,
        ])->assertTableActionEnabled('create');
    }

    public function test_status_tampil_bagian_di_tabel_admin(): void
    {
        $home = $this->halaman('home');
        $hero = $home->sections()->where('type', PageSection::TYPE_HERO)->firstOrFail();

        $this->assertTrue($hero->isAktifTampil());

        Livewire::test(SectionsRelationManager::class, [
            'ownerRecord' => $home,
            'pageClass' => EditPage::class,
        ])->assertSee('Tampil di website');

        $hero->update(['is_visible' => false]);
        $this->assertFalse($hero->fresh()->isAktifTampil());

        Livewire::test(SectionsRelationManager::class, [
            'ownerRecord' => $home,
            'pageClass' => EditPage::class,
        ])->assertSee('Disembunyikan');
    }

    public function test_bagian_kembar_lama_dinonaktifkan_tanpa_dihapus(): void
    {
        $home = $this->halaman('home');
        $hero = $home->sections()->where('type', PageSection::TYPE_HERO)->firstOrFail();

        // Simulasikan data kembar dari sebelum aturan blok tunggal ada.
        $kembarId = DB::table('page_sections')->insertGetId([
            'page_id' => $home->id,
            'type' => PageSection::TYPE_HERO,
            'heading' => json_encode(['id' => 'Hero Kembar Lama', 'en' => 'Old Twin Hero']),
            'is_visible' => true,
            'sort_order' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Website hanya merender Hero pertama (sesuai urutan).
        $this->get('/')
            ->assertOk()
            ->assertSee($hero->t('heading', 'id'))
            ->assertDontSee('Hero Kembar Lama');

        // Migrasi merapikan data lama: kembar disembunyikan, tidak dihapus.
        $migration = require database_path('migrations/2026_12_29_000021_nonaktifkan_bagian_kembar.php');
        $migration->up();

        $kembar = PageSection::withTrashed()->findOrFail($kembarId);

        $this->assertFalse($kembar->is_visible);
        $this->assertNull($kembar->deleted_at);
        $this->assertTrue($hero->fresh()->is_visible);

        // Menyalakan kembali blok kembar lewat admin membuat blok utama
        // disembunyikan (tidak dihapus) dan blok yang dinyalakan yang tampil.
        $kembar->update(['is_visible' => true]);

        $this->assertFalse($hero->fresh()->is_visible);
        $this->assertNull($hero->fresh()->deleted_at);
        $this->assertTrue($kembar->fresh()->isAktifTampil());

        $this->get('/')
            ->assertOk()
            ->assertSee('Hero Kembar Lama')
            ->assertDontSee($hero->t('heading', 'id'));
    }

    public function test_simpan_dan_lihat_website_dari_halaman_ubah(): void
    {
        $page = $this->halaman('about');

        Livewire::test(EditPage::class, ['record' => $page->getKey()])
            ->assertSee('Simpan dan Lihat Website')
            ->fillForm(['title.id' => 'Tentang Octa Baru'])
            ->call('saveAndViewWebsite')
            ->assertHasNoFormErrors()
            ->assertRedirect($page->url());

        $this->assertSame('Tentang Octa Baru', $page->fresh()->t('title', 'id'));
    }

    public function test_peringatan_perubahan_belum_disimpan_aktif(): void
    {
        $this->assertTrue(Filament::hasUnsavedChangesAlerts());
    }
}
