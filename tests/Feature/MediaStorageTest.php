<?php

namespace Tests\Feature;

use App\Filament\Pages\UmumKontak;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\RelationManagers\SectionsRelationManager;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Setting;
use App\Models\User;
use App\Support\ImageOptimizer;
use App\Support\Media;
use App\Support\PostContent;
use App\Support\Urls;
use Database\Seeders\PageSeeder;
use Database\Seeders\SettingSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Tahap C: pemilihan penyimpanan media lewat MEDIA_DISK, URL lokal/R2,
 * upload gambar/video ke disk aktif, kompatibilitas media lama, fallback,
 * dan perintah migrasi media lama ke R2 (dry-run, idempoten, verifikasi).
 */
class MediaStorageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Pastikan default tes = penyimpanan lokal.
        config(['media.disk' => 'uploads']);
        Storage::fake('uploads');
    }

    public function test_pemilihan_disk_media_mengikuti_config_dan_default_lokal(): void
    {
        $this->assertSame('uploads', Media::diskName());
        $this->assertTrue(Media::isLocal());
        $this->assertSame(config('filament.default_filesystem_disk'), Media::diskName());

        config(['media.disk' => 'r2']);
        $this->assertSame('r2', Media::diskName());
        $this->assertFalse(Media::isLocal());
    }

    public function test_url_media_lokal_mendukung_path_lama_dan_uploads_ganda_dinormalisasi(): void
    {
        $this->assertSame(asset('uploads/posts/a.png'), Media::url('posts/a.png'));
        $this->assertSame(asset('uploads/posts/a.png'), Media::url('/uploads/posts/a.png'));
        $this->assertSame(asset('uploads/posts/a.png'), Urls::media('uploads/posts/a.png'));
        $this->assertSame('https://cdn.contoh.test/a.png', Media::url('https://cdn.contoh.test/a.png'));
        $this->assertNull(Media::url(null));
        $this->assertNull(Media::url(''));
    }

    public function test_url_media_r2_memakai_r2_public_url_tanpa_membocorkan_kredensial(): void
    {
        config([
            'media.disk' => 'r2',
            'filesystems.disks.r2' => [
                'driver' => 's3',
                'key' => 'kunci-uji-rahasia',
                'secret' => 'rahasia-uji-jangan-bocor',
                'region' => 'auto',
                'bucket' => 'bucket-uji',
                'endpoint' => 'https://akunuji.r2.cloudflarestorage.com',
                'url' => 'https://media.contoh.test',
                'use_path_style_endpoint' => true,
                'visibility' => 'public',
                'throw' => false,
                'report' => false,
            ],
        ]);

        $url = Media::url('posts/gambar.png');

        $this->assertSame('https://media.contoh.test/posts/gambar.png', $url);
        $this->assertStringNotContainsString('kunci-uji', (string) $url);
        $this->assertStringNotContainsString('rahasia-uji', (string) $url);
        $this->assertStringNotContainsString('/uploads/', (string) $url);
    }

    public function test_media_tidak_ditemukan_memakai_gambar_pengganti(): void
    {
        $this->assertFileExists(public_path(Media::PLACEHOLDER));
        $this->assertSame(asset(Media::PLACEHOLDER), Media::urlOrPlaceholder('tidak/ada.png'));
        $this->assertSame(asset(Media::PLACEHOLDER), Media::url('tidak/ada.png', Media::PLACEHOLDER, true));
        $this->assertSame(asset('images/media-placeholder.svg'), Media::placeholderUrl());

        Storage::disk('uploads')->put('ada.png', 'isi');
        $this->assertSame(asset('uploads/ada.png'), Media::url('ada.png', Media::PLACEHOLDER, true));
    }

    public function test_media_lama_di_disk_lokal_tetap_bisa_diakses(): void
    {
        Storage::disk('uploads')->put('legacy/logo-lama.png', 'gambar-lama');

        $this->assertTrue(Media::exists('legacy/logo-lama.png'));
        $this->assertTrue(Media::exists('uploads/legacy/logo-lama.png'));
        $this->assertSame(asset('uploads/legacy/logo-lama.png'), Urls::media('legacy/logo-lama.png'));
    }

    public function test_konten_artikel_menulis_ulang_url_uploads_lama_hanya_saat_disk_awan(): void
    {
        $html = '<p><img src="/uploads/posts/lama.png" alt="x"></p>';

        // Saat lokal, HTML lama dibiarkan apa adanya (kompatibel penuh).
        $this->assertStringContainsString('src="/uploads/posts/lama.png"', PostContent::render($html));

        config([
            'media.disk' => 'r2',
            'filesystems.disks.r2' => [
                'driver' => 's3',
                'key' => 'uji',
                'secret' => 'uji',
                'region' => 'auto',
                'bucket' => 'uji',
                'endpoint' => 'https://akun.r2.cloudflarestorage.com',
                'url' => 'https://media.contoh.test',
                'use_path_style_endpoint' => true,
                'visibility' => 'public',
                'throw' => false,
                'report' => false,
            ],
        ]);

        $hasil = PostContent::render($html);

        $this->assertStringContainsString('src="https://media.contoh.test/posts/lama.png"', $hasil);
        $this->assertStringNotContainsString('/uploads/posts/lama.png', $hasil);
    }

    public function test_upload_gambar_dan_video_admin_masuk_ke_disk_aktif_r2(): void
    {
        $this->useR2Fake();
        $this->seed([SettingSeeder::class, PageSeeder::class]);

        $this->actingAs(User::factory()->superAdmin()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $home = Page::query()->where('key', 'home')->firstOrFail();
        $hero = $home->sections()->where('type', PageSection::TYPE_HERO)->firstOrFail();

        Livewire::test(SectionsRelationManager::class, [
            'ownerRecord' => $home,
            'pageClass' => EditPage::class,
        ])->mountTableAction('edit', $hero)
            ->fillForm([
                'type' => PageSection::TYPE_HERO,
                'is_visible' => true,
                'eyebrow' => ['id' => 'JUDUL KECIL', 'en' => 'SMALL TITLE'],
                'heading' => ['id' => 'Judul Hero R2', 'en' => 'R2 Hero Title'],
                'body' => ['id' => 'Deskripsi hero', 'en' => 'Hero description'],
                'data' => [
                    'slides' => [
                        ['type' => 'image', 'media' => [UploadedFile::fake()->image('latar.png', 1920, 1080)]],
                        ['type' => 'video', 'media' => [UploadedFile::fake()->create('klip.mp4', 500, 'video/mp4')]],
                    ],
                    'buttons' => [
                        ['label' => ['id' => 'Lihat Layanan', 'en' => 'View Services'], 'url' => 'layanan.html', 'style' => 'primary'],
                    ],
                ],
            ])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        $hero->refresh();
        $gambar = $hero->data['slides'][0]['media'];
        $video = $hero->data['slides'][1]['media'];

        $this->assertMatchesRegularExpression('#^hero/[A-Za-z0-9]{40}\.png$#', $gambar);
        $this->assertMatchesRegularExpression('#^hero-video/[A-Za-z0-9]{40}\.mp4$#', $video);
        Storage::disk('r2')->assertExists($gambar);
        Storage::disk('r2')->assertExists($video);
        Storage::disk('uploads')->assertMissing($gambar);
        Storage::disk('uploads')->assertMissing($video);
    }

    public function test_image_optimizer_dan_audio_upload_memakai_disk_aktif(): void
    {
        $this->useR2Fake();

        $path = ImageOptimizer::store(UploadedFile::fake()->image('foto.png', 2400, 1200), 'umum');

        $this->assertNotNull($path);
        $this->assertMatchesRegularExpression('#^umum/[A-Za-z0-9]{40}\.png$#', $path);
        Storage::disk('r2')->assertExists($path);
        Storage::disk('uploads')->assertMissing($path);

        $this->seed([SettingSeeder::class]);
        $this->actingAs(User::factory()->superAdmin()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(UmumKontak::class)
            ->set('data.audio_path', [])
            ->fillForm(['audio_path' => UploadedFile::fake()->create('musik.mp3', 300, 'audio/mpeg')])
            ->call('save')
            ->assertHasNoFormErrors();

        $audio = Setting::get('audio_path');

        $this->assertMatchesRegularExpression('#^audio/[A-Za-z0-9]{40}\.mp3$#', $audio);
        Storage::disk('r2')->assertExists($audio);
        Storage::disk('uploads')->assertMissing($audio);
    }

    public function test_migrasi_media_dry_run_tidak_menyalin_dan_tidak_menghapus_sumber(): void
    {
        $this->useR2Fake();
        Storage::disk('uploads')->put('lama/a.png', 'gambar-a');
        Storage::disk('uploads')->put('lama/b.mp4', 'video-b');

        $this->artisan('octa:media-migrate', ['--dry-run' => true])
            ->expectsOutputToContain('[DRY-RUN]')
            ->expectsOutputToContain('[SALIN]')
            ->expectsOutputToContain('Disalin/ditimpa: 2')
            ->assertSuccessful();

        Storage::disk('r2')->assertMissing('lama/a.png');
        Storage::disk('r2')->assertMissing('lama/b.mp4');
        Storage::disk('uploads')->assertExists('lama/a.png');
        Storage::disk('uploads')->assertExists('lama/b.mp4');
    }

    public function test_migrasi_media_menyalin_dengan_verifikasi_idempoten_dan_tidak_menghapus_sumber(): void
    {
        $this->useR2Fake();
        Storage::disk('uploads')->put('lama/a.png', 'gambar-a');
        Storage::disk('uploads')->put('lama/b.bin', random_bytes(64));

        $this->artisan('octa:media-migrate')
            ->expectsOutputToContain('[OK]')
            ->expectsOutputToContain('Disalin/ditimpa: 2')
            ->assertSuccessful();

        $this->assertSame('gambar-a', Storage::disk('r2')->get('lama/a.png'));
        $this->assertSame(Storage::disk('uploads')->get('lama/b.bin'), Storage::disk('r2')->get('lama/b.bin'));
        Storage::disk('uploads')->assertExists('lama/a.png');
        Storage::disk('uploads')->assertExists('lama/b.bin');

        // Jalankan ulang: semua berkas sudah sama -> dilewati (idempoten).
        $this->artisan('octa:media-migrate')
            ->expectsOutputToContain('sudah sama (dilewati): 2')
            ->assertSuccessful();

        // Isi berbeda di tujuan tidak ditimpa tanpa --force.
        Storage::disk('r2')->put('lama/a.png', 'isi-berbeda');

        $this->artisan('octa:media-migrate')
            ->expectsOutputToContain('[KONFLIK]')
            ->expectsOutputToContain('konflik: 1')
            ->assertSuccessful();

        $this->assertSame('isi-berbeda', Storage::disk('r2')->get('lama/a.png'));

        // Dengan --force eksplisit baru ditimpa dan diverifikasi.
        $this->artisan('octa:media-migrate', ['--force' => true])
            ->expectsOutputToContain('[OK]')
            ->assertSuccessful();

        $this->assertSame('gambar-a', Storage::disk('r2')->get('lama/a.png'));
        Storage::disk('uploads')->assertExists('lama/a.png');
    }

    public function test_migrasi_media_menolak_tujuan_lokal_atau_sama_dengan_sumber(): void
    {
        config(['media.disk' => 'uploads']);

        $this->artisan('octa:media-migrate', ['--disk' => 'local'])
            ->expectsOutputToContain('penyimpanan lokal')
            ->assertFailed();

        $this->artisan('octa:media-migrate')
            ->expectsOutputToContain('Tidak ada yang perlu dipindahkan')
            ->assertFailed();
    }

    /**
     * Aktifkan disk r2 palsu (tanpa jaringan) dan jadikan disk media aktif.
     */
    protected function useR2Fake(): void
    {
        config(['media.disk' => 'r2']);
        Storage::fake('r2');
        Storage::fake('uploads');
    }
}
