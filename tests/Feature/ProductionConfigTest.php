<?php

namespace Tests\Feature;

use App\Support\ProductionConfig;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Tahap C: validasi konfigurasi production, health check, dan perintah
 * pendukung deployment (octa:config-check, octa:migrate).
 */
class ProductionConfigTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $cadangan = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->cadangan = [
            'app.key' => config('app.key'),
            'app.debug' => config('app.debug'),
            'app.url' => config('app.url'),
            'database.default' => config('database.default'),
            'database.connections.pgsql' => config('database.connections.pgsql'),
            'database.connections.sqlite' => config('database.connections.sqlite'),
            'media.disk' => config('media.disk'),
            'filesystems.disks.r2' => config('filesystems.disks.r2'),
            'session.driver' => config('session.driver'),
        ];
    }

    protected function tearDown(): void
    {
        config($this->cadangan);
        ProductionConfig::class; // pastikan kelas tetap termuat

        parent::tearDown();
    }

    /**
     * Konfigurasi production lengkap dan aman (tanpa kredensial asli).
     */
    protected function konfigurasiValid(): void
    {
        config([
            'app.key' => 'base64:'.base64_encode(random_bytes(32)),
            'app.debug' => false,
            'app.url' => 'https://octa.contoh.test',
            'database.default' => 'pgsql',
            'database.connections.pgsql' => array_merge(config('database.connections.pgsql'), [
                'url' => null,
                'host' => 'db.contoh.test',
                'port' => '5432',
                'database' => 'octa_cms',
                'username' => 'octa',
                'password' => 'rahasia-uji',
            ]),
            'media.disk' => 'r2',
            'filesystems.disks.r2' => array_merge(config('filesystems.disks.r2'), [
                'key' => 'kunci-uji',
                'secret' => 'rahasia-uji',
                'bucket' => 'bucket-uji',
                'endpoint' => 'https://akun.r2.cloudflarestorage.com',
                'url' => 'https://media.contoh.test',
                'region' => 'auto',
            ]),
            'session.driver' => 'database',
        ]);
    }

    public function test_konfigurasi_production_lengkap_tidak_memiliki_masalah(): void
    {
        $this->konfigurasiValid();

        $this->assertSame([], ProductionConfig::problems());
        ProductionConfig::assertValid();
    }

    public function test_production_menolak_sqlite_diam_diam_dan_app_key_kosong(): void
    {
        $this->konfigurasiValid();
        config([
            'app.key' => '',
            'app.debug' => true,
            'app.url' => 'http://localhost:8000',
            'database.default' => 'sqlite',
            'session.driver' => 'array',
        ]);

        $masalah = implode("\n", ProductionConfig::problems());

        $this->assertStringContainsString('APP_KEY', $masalah);
        $this->assertStringContainsString('APP_DEBUG', $masalah);
        $this->assertStringContainsString('APP_URL', $masalah);
        $this->assertStringContainsString('SQLite', $masalah);
        $this->assertStringContainsString('SESSION_DRIVER', $masalah);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('DB_CONNECTION masih SQLite');
        ProductionConfig::assertValid();
    }

    public function test_production_menolak_kredensial_r2_yang_belum_lengkap(): void
    {
        $this->konfigurasiValid();
        config([
            'filesystems.disks.r2.key' => null,
            'filesystems.disks.r2.secret' => '',
            'filesystems.disks.r2.bucket' => null,
            'filesystems.disks.r2.endpoint' => null,
            'filesystems.disks.r2.url' => null,
        ]);

        $masalah = implode("\n", ProductionConfig::problems());

        $this->assertStringContainsString('R2_ACCESS_KEY_ID', $masalah);
        $this->assertStringContainsString('R2_SECRET_ACCESS_KEY', $masalah);
        $this->assertStringContainsString('R2_BUCKET', $masalah);
        $this->assertStringContainsString('R2_ENDPOINT', $masalah);
        $this->assertStringContainsString('R2_PUBLIC_URL', $masalah);
    }

    public function test_production_menolak_media_disk_tidak_dikenal_dan_db_tanpa_isi(): void
    {
        $this->konfigurasiValid();
        config([
            'media.disk' => 'disk-aneh',
            'database.connections.pgsql.host' => '',
            'database.connections.pgsql.database' => '',
            'database.connections.pgsql.username' => '',
            'database.connections.pgsql.password' => '',
        ]);

        $masalah = implode("\n", ProductionConfig::problems());

        $this->assertStringContainsString('MEDIA_DISK "disk-aneh"', $masalah);
        $this->assertStringContainsString('DB_HOST', $masalah);
        $this->assertStringContainsString('DB_DATABASE', $masalah);
        $this->assertStringContainsString('DB_USERNAME', $masalah);
        $this->assertStringContainsString('DB_PASSWORD', $masalah);
    }

    public function test_production_menerima_database_hanya_lewat_db_url_postgresql_ssl(): void
    {
        $this->konfigurasiValid();
        config([
            'database.connections.pgsql' => array_merge(config('database.connections.pgsql'), [
                'url' => 'postgresql://octa:rahasia-uji@db.contoh.test:5432/octa_cms?sslmode=require',
                'host' => null,
                'port' => null,
                'database' => null,
                'username' => null,
                'password' => null,
            ]),
        ]);

        $this->assertSame([], ProductionConfig::problems());
    }

    public function test_production_menerima_penyimpanan_lokal_dengan_folder_bisa_ditulis(): void
    {
        $this->konfigurasiValid();
        config(['media.disk' => 'uploads']);

        // public/uploads ada di repo dan bisa ditulis pada lingkungan tes.
        $this->assertSame([], ProductionConfig::problems());
    }

    public function test_perintah_octa_config_check_berhasil_dan_gagal_dengan_pesan_jelas(): void
    {
        $this->konfigurasiValid();
        $this->artisan('octa:config-check')
            ->expectsOutputToContain('Konfigurasi production lengkap')
            ->assertSuccessful();

        config(['database.default' => 'sqlite', 'app.key' => '']);
        $this->artisan('octa:config-check')
            ->expectsOutputToContain('DB_CONNECTION masih SQLite')
            ->expectsOutputToContain('APP_KEY')
            ->assertFailed();
    }

    public function test_health_check_up_mengembalikan_200(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_perintah_octa_migrate_aman_dijalankan_berulang_di_sqlite(): void
    {
        // Tes berjalan di SQLite :memory:; migrasi sudah dijalankan RefreshDatabase/awal.
        $this->artisan('octa:migrate', ['--force' => true])
            ->expectsOutputToContain('Menjalankan migrasi database')
            ->assertSuccessful();

        $this->assertContains(DB::connection()->getDriverName(), ['sqlite', 'mysql', 'mariadb', 'pgsql']);
    }
}
