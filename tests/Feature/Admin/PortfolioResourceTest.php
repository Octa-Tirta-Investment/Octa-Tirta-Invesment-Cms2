<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Portfolios\Pages\CreatePortfolio;
use App\Filament\Resources\Portfolios\Pages\EditPortfolio;
use App\Filament\Resources\Portfolios\Pages\ListPortfolios;
use App\Filament\Resources\Portfolios\RelationManagers\GalleryRelationManager;
use App\Filament\Resources\Portfolios\Schemas\PortfolioForm;
use App\Models\Portfolio;
use App\Models\PortfolioImage;
use App\Models\User;
use Database\Seeders\PageSeeder;
use Database\Seeders\PortfolioSeeder;
use Database\Seeders\SettingSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PortfolioResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');

        $this->actingAs(User::factory()->superAdmin()->create());

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->seed([SettingSeeder::class, PageSeeder::class, PortfolioSeeder::class]);
    }

    protected function swro(): Portfolio
    {
        return Portfolio::query()->where('slug', 'instalasi-swro')->firstOrFail();
    }

    /**
     * Data form lengkap untuk proyek yang sudah ada (dipakai saat mengedit).
     *
     * @param  array<int, array<string, mixed>>|null  $blocks
     * @return array<string, mixed>
     */
    protected function isianEdit(Portfolio $portfolio, ?array $blocks = null): array
    {
        $blocks ??= PortfolioForm::siapkanBlokUntukForm($portfolio->blocks);

        // State FileUpload di form berupa array; fillForm() melewati hidrasi otomatis.
        foreach ($blocks as $i => $block) {
            if (($block['type'] ?? null) === 'image' && is_string($block['media'] ?? null)) {
                $blocks[$i]['media'] = [$block['media']];
            }
        }

        return [
            'title' => $portfolio->title,
            'slug' => $portfolio->slug,
            'slug_auto' => false,
            'category' => $portfolio->category,
            'summary' => $portfolio->summary,
            'client' => $portfolio->client,
            'location' => $portfolio->location,
            'capacity' => $portfolio->capacity,
            'year' => $portfolio->year,
            'cover_path' => filled($portfolio->cover_path) ? [$portfolio->cover_path] : [],
            'status' => $portfolio->status,
            'is_featured' => $portfolio->is_featured,
            'blocks' => $blocks,
        ];
    }

    public function test_daftar_portofolio_bisa_dibuka_admin(): void
    {
        $this->get('/admin/portofolio')
            ->assertOk()
            ->assertSee('Portofolio')
            ->assertSee('Instalasi SWRO')
            ->assertSee('MESIN')
            ->assertSee('Terbit');

        $swro = $this->swro();

        Livewire::test(ListPortfolios::class)
            ->assertTableColumnStateSet('status', 'Terbit', $swro)
            ->assertTableColumnStateSet('category', 'MESIN', $swro);
    }

    public function test_blok_swro_lama_lengkap_dan_siap_diedit(): void
    {
        $swro = $this->swro();
        $blocks = $swro->blocks;

        $this->assertCount(8, $blocks);
        $this->assertSame([
            'rich_text', 'rich_text', 'rich_text', 'bullet_list', 'image', 'process_steps', 'image', 'comparison_table',
        ], array_column($blocks, 'type'));

        $this->assertCount(9, $blocks[5]['items']);
        $this->assertSame('Seawater Intake (Pengambilan Air Laut)', $blocks[5]['items'][0]['id']);
        $this->assertSame('Disinfection - UV Light untuk desinfeksi non-kimia', $blocks[5]['items'][8]['id']);
        $this->assertSame('Untuk Air Payau (sungai/Air Tanah), proses sama dengan sistem RO menggunakan BWRO', $blocks[5]['note']['id']);

        $table = $blocks[7];
        $this->assertSame('Perbandingan Teknologi SWRO vs BWRO', $table['heading']['id']);
        $this->assertSame(['SWRO', 'BWRO'], $table['columns']);
        $this->assertSame('Aspek Teknologi', $table['aspect_label']['id']);
        $this->assertCount(3, $table['groups']);
        $this->assertSame('1. Teknologi Membran', $table['groups'][0]['title']['id']);
        $this->assertCount(3, $table['groups'][0]['rows']);
        $this->assertCount(1, $table['groups'][1]['rows']);
        $this->assertCount(2, $table['groups'][2]['rows']);
        $this->assertSame('Sea Water Membranes', $table['groups'][0]['rows'][0]['values'][0]['id']);
        $this->assertSame('Brackish Water Membranes', $table['groups'][0]['rows'][0]['values'][1]['id']);

        $form = PortfolioForm::siapkanBlokUntukForm($blocks);
        $this->assertSame('SWRO', $form[7]['col_1']);
        $this->assertSame('BWRO', $form[7]['col_2']);
        $this->assertSame('1. Teknologi Membran', $form[7]['groups'][0]['title']['id']);
        $this->assertSame('Sea Water Membranes', $form[7]['groups'][0]['rows'][0]['value_1']['id']);
        $this->assertSame('Brackish Water Membranes', $form[7]['groups'][0]['rows'][0]['value_2']['id']);
        $this->assertSame('Mencegah fouling & scaling', $form[7]['groups'][2]['rows'][0]['value_1']['id']);
        $this->assertSame('Prevent fouling & scaling', $form[7]['groups'][2]['rows'][0]['value_1']['en']);

        $balik = PortfolioForm::rapikanBlokUntukSimpan($form);
        $this->assertCount(8, $balik);
        $this->assertSame(['SWRO', 'BWRO'], $balik[7]['columns']);
        $this->assertCount(9, $balik[5]['items']);
        $this->assertSame(['Mencegah fouling & scaling', 'Prevent fouling & scaling'], array_values($balik[7]['groups'][2]['rows'][0]['values'][0]));
        $this->assertSame('Seawater Intake (Pengambilan Air Laut)', $balik[5]['items'][0]['id']);
    }

    public function test_admin_bisa_membuat_proyek_baru_dengan_semua_jenis_blok(): void
    {
        Livewire::test(CreatePortfolio::class)
            ->fillForm([
                'title' => ['id' => 'Proyek Uji', 'en' => 'Test Project'],
                'slug_auto' => true,
                'category' => ['id' => 'MESIN', 'en' => 'MACHINE'],
                'summary' => ['id' => 'Ringkasan proyek uji.', 'en' => 'Test project summary.'],
                'client' => 'PT Contoh',
                'location' => 'Bandung',
                'capacity' => '50 m3/jam',
                'year' => 2026,
                'cover_path' => UploadedFile::fake()->image('sampul.png', 1200, 675),
                'status' => 'published',
                'is_featured' => true,
                'blocks' => [
                    [
                        'type' => 'rich_text',
                        'heading' => ['id' => 'Tentang', 'en' => 'About'],
                        'body' => ['id' => 'Paragraf proyek.', 'en' => 'Project paragraph.'],
                    ],
                    [
                        'type' => 'bullet_list',
                        'heading' => ['id' => 'Keunggulan', 'en' => 'Advantages'],
                        'items' => [
                            ['id' => 'Poin A', 'en' => 'Point A'],
                            ['id' => 'Poin B', 'en' => 'Point B'],
                        ],
                    ],
                    [
                        'type' => 'process_steps',
                        'heading' => ['id' => 'Proses', 'en' => 'Process'],
                        'items' => [
                            ['id' => 'Langkah 1', 'en' => 'Step 1'],
                            ['id' => 'Langkah 2', 'en' => 'Step 2'],
                        ],
                        'note' => ['id' => 'Catatan proses', 'en' => 'Process note'],
                    ],
                    [
                        'type' => 'comparison_table',
                        'heading' => ['id' => 'Tabel Uji', 'en' => 'Test Table'],
                        'aspect_label' => ['id' => 'Aspek', 'en' => 'Aspect'],
                        'col_1' => 'Kolom A',
                        'col_2' => 'Kolom B',
                        'groups' => [
                            [
                                'title' => ['id' => 'Grup 1', 'en' => 'Group 1'],
                                'rows' => [
                                    [
                                        'label' => ['id' => 'Baris 1', 'en' => 'Row 1'],
                                        'value_1' => ['id' => 'Nilai A1', 'en' => 'Value A1'],
                                        'value_2' => ['id' => 'Nilai B1', 'en' => 'Value B1'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                    [
                        'type' => 'image',
                        'media' => [UploadedFile::fake()->image('blok.png', 1200, 675)],
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $proyek = Portfolio::query()->where('slug', 'proyek-uji')->firstOrFail();

        $this->assertSame(2, $proyek->sort_order);
        $this->assertSame('published', $proyek->status);
        $this->assertTrue($proyek->is_featured);
        $this->assertSame('2026', (string) $proyek->year);
        $this->assertSame('PT Contoh', $proyek->client);
        $this->assertMatchesRegularExpression('#^portfolios/[A-Za-z0-9]{40}\.png$#', $proyek->cover_path);
        Storage::disk('uploads')->assertExists($proyek->cover_path);
        $this->assertStringStartsWith('[', (string) $proyek->getRawOriginal('blocks'));

        $blocks = $proyek->blocks;
        $this->assertCount(5, $blocks);

        $jenis = collect($blocks)->keyBy('type');
        $this->assertSame(['bullet_list', 'comparison_table', 'image', 'process_steps', 'rich_text'], $jenis->keys()->sort()->values()->all());

        $this->assertSame('Paragraf proyek.', $jenis['rich_text']['body']['id']);
        $this->assertSame('Point B', $jenis['bullet_list']['items'][1]['en']);
        $this->assertCount(2, $jenis['process_steps']['items']);
        $this->assertSame('Catatan proses', $jenis['process_steps']['note']['id']);
        $this->assertSame(['Kolom A', 'Kolom B'], $jenis['comparison_table']['columns']);
        $this->assertSame('Aspek', $jenis['comparison_table']['aspect_label']['id']);
        $this->assertSame('Grup 1', $jenis['comparison_table']['groups'][0]['title']['id']);
        $this->assertSame('Baris 1', $jenis['comparison_table']['groups'][0]['rows'][0]['label']['id']);
        $this->assertSame(['Nilai A1', 'Value A1'], array_values($jenis['comparison_table']['groups'][0]['rows'][0]['values'][0]));
        $this->assertSame(['Nilai B1', 'Value B1'], array_values($jenis['comparison_table']['groups'][0]['rows'][0]['values'][1]));
        $media = $jenis['image']['media'];
        $this->assertMatchesRegularExpression('#^portfolios/[A-Za-z0-9]{40}\.png$#', $media);
        Storage::disk('uploads')->assertExists($media);

        $this->get('/portofolio/proyek-uji')
            ->assertOk()
            ->assertSee('Proyek Uji')
            ->assertSee('Paragraf proyek.')
            ->assertSee('Poin A')
            ->assertSee('Langkah 2')
            ->assertSee('Catatan proses')
            ->assertSee('Tabel Uji')
            ->assertSee('Kolom A')
            ->assertSee('Nilai B1')
            ->assertSee('/uploads/'.$media, false);
    }

    public function test_kolom_tabel_dan_sembilan_langkah_proses_bisa_diedit_dari_admin(): void
    {
        $swro = $this->swro();
        $blocks = PortfolioForm::siapkanBlokUntukForm($swro->blocks);

        $blocks[5]['items'][0]['id'] = 'Seawater Intake Baru';
        $blocks[5]['items'][0]['en'] = 'New Seawater Intake';
        $blocks[5]['heading']['id'] = 'Proses Baru';
        $blocks[7]['heading']['id'] = 'Perbandingan Baru SWRO vs BWRO';
        $blocks[7]['groups'][0]['rows'][1]['value_1'] = ['id' => '> 99,9%', 'en' => '> 99.9%'];
        $blocks[7]['groups'][2]['rows'][0]['value_2'] = ['id' => 'Fokus scaling baru', 'en' => 'New scaling focus'];

        Livewire::test(EditPortfolio::class, ['record' => $swro->getKey()])
            ->fillForm($this->isianEdit($swro, $blocks))
            ->call('save')
            ->assertHasNoFormErrors();

        $swro->refresh();

        $this->assertSame('Seawater Intake Baru', $swro->blocks[5]['items'][0]['id']);
        $this->assertSame('Proses Baru', $swro->blocks[5]['heading']['id']);
        $this->assertCount(9, $swro->blocks[5]['items']);
        $this->assertSame('Perbandingan Baru SWRO vs BWRO', $swro->blocks[7]['heading']['id']);
        $this->assertSame('> 99,9%', $swro->blocks[7]['groups'][0]['rows'][1]['values'][0]['id']);
        $this->assertSame('> 99.9%', $swro->blocks[7]['groups'][0]['rows'][1]['values'][0]['en']);
        $this->assertSame('Fokus scaling baru', $swro->blocks[7]['groups'][2]['rows'][0]['values'][1]['id']);

        $this->get('/portofolio')
            ->assertOk()
            ->assertSee('Seawater Intake Baru')
            ->assertSee('Proses Baru')
            ->assertSee('Perbandingan Baru SWRO vs BWRO')
            ->assertSee('&gt; 99,9%', false)
            ->assertSee('Fokus scaling baru');

        $this->get('/en/portofolio')
            ->assertOk()
            ->assertSee('New Seawater Intake')
            ->assertSee('&gt; 99.9%', false)
            ->assertSee('New scaling focus');
    }

    public function test_judul_kategori_dan_ringkasan_wajib_diisi(): void
    {
        Livewire::test(CreatePortfolio::class)
            ->fillForm([
                'title' => ['id' => ''],
                'category' => ['id' => ''],
                'summary' => ['id' => ''],
            ])
            ->call('create')
            ->assertHasFormErrors(['title.id', 'category.id', 'summary.id']);

        $this->assertDatabaseCount('portfolios', 1);
    }

    public function test_slug_otomatis_unik_dan_proyek_terbit_mempertahankan_slug(): void
    {
        foreach (['Proyek Uji', 'Proyek Uji'] as $judul) {
            Livewire::test(CreatePortfolio::class)
                ->fillForm([
                    'title' => ['id' => $judul, 'en' => $judul],
                    'slug_auto' => true,
                    'category' => ['id' => 'MESIN', 'en' => 'MACHINE'],
                    'summary' => ['id' => 'Ringkasan', 'en' => 'Summary'],
                    'status' => 'draft',
                ])
                ->call('create')
                ->assertHasNoFormErrors();
        }

        $slug = Portfolio::query()->whereIn('slug', ['proyek-uji', 'proyek-uji-2'])->pluck('slug')->sort()->values()->all();
        $this->assertSame(['proyek-uji', 'proyek-uji-2'], $slug);

        // Proyek yang sudah terbit: slug tidak ikut berubah saat judul diganti.
        $swro = $this->swro();
        $data = $this->isianEdit($swro);
        $data['title'] = ['id' => 'Instalasi SWRO Baru', 'en' => 'SWRO Installation'];
        $data['slug_auto'] = true;

        Livewire::test(EditPortfolio::class, ['record' => $swro->getKey()])
            ->fillForm($data)
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Instalasi SWRO Baru', $swro->fresh()->t('title', 'id'));
        $this->assertSame('instalasi-swro', $swro->fresh()->slug);
    }

    public function test_galeri_bisa_ditambah_diubah_diurutkan_dan_dihapus(): void
    {
        $swro = $this->swro();
        $this->assertSame(4, $swro->images()->count());

        $komponen = Livewire::test(GalleryRelationManager::class, [
            'ownerRecord' => $swro,
            'pageClass' => EditPortfolio::class,
        ]);

        $komponen->mountTableAction('create')
            ->fillForm([
                'image_path' => [UploadedFile::fake()->image('galeri.png', 1200, 675)],
                'caption' => ['id' => 'Foto baru', 'en' => 'New photo'],
            ])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        $baru = PortfolioImage::query()->where('portfolio_id', $swro->id)->orderByDesc('id')->firstOrFail();

        $this->assertMatchesRegularExpression('#^portfolios/[A-Za-z0-9]{40}\.png$#', $baru->image_path);
        Storage::disk('uploads')->assertExists($baru->image_path);
        $this->assertSame('Foto baru', $baru->t('caption', 'id'));
        $this->assertSame('New photo', $baru->t('caption', 'en'));
        $this->assertSame(5, $baru->sort_order);

        $this->get('/portofolio')
            ->assertOk()
            ->assertSee('/uploads/'.$baru->image_path, false)
            ->assertSee('alt="Foto baru"', false);

        // Ubah keterangan gambar.
        Livewire::test(GalleryRelationManager::class, [
            'ownerRecord' => $swro,
            'pageClass' => EditPortfolio::class,
        ])->mountTableAction('edit', $baru)
            ->fillForm([
                'image_path' => [$baru->image_path],
                'caption' => ['id' => 'Keterangan diubah', 'en' => 'Caption changed'],
            ])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        $this->assertSame('Keterangan diubah', $baru->fresh()->t('caption', 'id'));

        // Naik / turun urutan galeri.
        $galeri = $swro->images()->get();
        $pertama = $galeri->first();
        $kedua = $galeri->get(1);

        Livewire::test(GalleryRelationManager::class, [
            'ownerRecord' => $swro,
            'pageClass' => EditPortfolio::class,
        ])->assertTableActionDisabled('naik', $pertama)
            ->callTableAction('turun', $pertama);

        $this->assertSame(2, $pertama->fresh()->sort_order);
        $this->assertSame(1, $kedua->fresh()->sort_order);

        Livewire::test(GalleryRelationManager::class, [
            'ownerRecord' => $swro,
            'pageClass' => EditPortfolio::class,
        ])->callTableAction('naik', $pertama);
        $this->assertSame(1, $pertama->fresh()->sort_order);

        // Geser urutan.
        $ids = $swro->images()->pluck('id')->all();
        Livewire::test(GalleryRelationManager::class, [
            'ownerRecord' => $swro,
            'pageClass' => EditPortfolio::class,
        ])->call('reorderTable', array_reverse($ids));
        $this->assertSame(array_reverse($ids), $swro->images()->pluck('id')->all());

        // Hapus gambar.
        Livewire::test(GalleryRelationManager::class, [
            'ownerRecord' => $swro,
            'pageClass' => EditPortfolio::class,
        ])->callTableAction('delete', $baru);

        $this->assertSoftDeleted('portfolio_images', ['id' => $baru->id]);
    }

    public function test_proyek_bisa_naik_turun_geser_dan_masuk_sampah(): void
    {
        $swro = $this->swro();
        $lain = Portfolio::factory()->create(['slug' => 'proyek-lain', 'status' => 'draft']);

        // Proyek baru masuk urutan terakhir.
        $this->assertSame(2, $lain->sort_order);

        Livewire::test(ListPortfolios::class)
            ->assertTableActionDisabled('naik', $swro)
            ->callTableAction('turun', $swro);

        $this->assertSame(2, $swro->fresh()->sort_order);
        $this->assertSame(1, $lain->fresh()->sort_order);

        Livewire::test(ListPortfolios::class)->callTableAction('naik', $swro);
        $this->assertSame(1, $swro->fresh()->sort_order);

        Livewire::test(ListPortfolios::class)->callTableAction('delete', $lain);
        $this->assertSoftDeleted('portfolios', ['id' => $lain->id]);

        Livewire::test(ListPortfolios::class)->callTableAction('restore', $lain->getKey());
        $this->assertNull($lain->fresh()->deleted_at);
    }
}
