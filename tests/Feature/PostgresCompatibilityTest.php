<?php

namespace Tests\Feature;

use Illuminate\Support\ConfigurationUrlParser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Tahap C: kompatibilitas PostgreSQL (database production yang disarankan di Render).
 *
 * Tes statis/konfigurasi selalu berjalan di SQLite in-memory. Tes integrasi
 * sungguhan hanya berjalan bila ekstensi pdo_pgsql ada dan variabel lingkungan
 * PG_TEST_DB diisi nama database uji berakhiran "_test" (tidak pernah octa_cms).
 */
class PostgresCompatibilityTest extends TestCase
{
    public function test_konfigurasi_postgresql_mendukung_ssl_dan_db_url(): void
    {
        $config = config('database.connections.pgsql');

        $this->assertSame('pgsql', $config['driver']);
        $this->assertArrayHasKey('sslmode', $config);
        $this->assertSame('public', $config['search_path']);

        $hasil = (new ConfigurationUrlParser)->parseConfiguration([
            'driver' => 'pgsql',
            'url' => 'postgresql://octa:rahasia@db.contoh.test:5432/octa_cms?sslmode=require',
        ]);

        $this->assertSame('pgsql', $hasil['driver']);
        $this->assertSame('db.contoh.test', $hasil['host']);
        $this->assertSame(5432, $hasil['port']);
        $this->assertSame('octa_cms', $hasil['database']);
        $this->assertSame('octa', $hasil['username']);
        $this->assertSame('rahasia', $hasil['password']);
        $this->assertSame('require', $hasil['sslmode']);

        // Skema URL "postgres://" juga dikenali sebagai pgsql.
        $this->assertSame('pgsql', (new ConfigurationUrlParser)->parseConfiguration('postgres://u:p@h:5432/db')['driver']);
    }

    public function test_migrasi_data_json_tidak_memakai_sintaks_khusus_mysql(): void
    {
        foreach ([
            '2026_12_17_000016_normalize_rich_text_and_about_icons.php',
            '2026_12_17_000017_rapikan_blok_portofolio.php',
        ] as $berkas) {
            $isi = (string) file_get_contents(database_path('migrations/'.$berkas));

            $this->assertStringContainsString("getDriverName() === 'pgsql'", $isi, $berkas.' harus punya cabang pgsql.');
            $this->assertStringContainsString('cast(? as json)', $isi, $berkas.' harus cast parameter ke json untuk PostgreSQL.');
            $this->assertStringNotContainsString('JSON_EXTRACT', $isi);
            $this->assertStringNotContainsString('JSON_SET', $isi);
        }

        // Kunci migrasi multi-instance memakai advisory lock PostgreSQL.
        $migrasi = (string) file_get_contents(app_path('Console/Commands/MigrateSafely.php'));
        $this->assertStringContainsString('pg_try_advisory_lock', $migrasi);
        $this->assertStringContainsString('pg_advisory_unlock', $migrasi);
        $this->assertStringContainsString('get_lock', $migrasi);
    }

    public function test_migrasi_dan_kueri_dasar_berjalan_di_postgresql_bila_db_uji_tersedia(): void
    {
        if (! extension_loaded('pdo_pgsql')) {
            $this->markTestSkipped('Ekstensi pdo_pgsql tidak terpasang di PHP lokal; tes integrasi PostgreSQL dilewati.');
        }

        $database = (string) getenv('PG_TEST_DB');

        if ($database === '' || ! str_ends_with($database, '_test')) {
            $this->markTestSkipped('PG_TEST_DB belum diisi dengan database uji berakhiran _test.');
        }

        config([
            'database.connections.pgsql_test' => [
                'driver' => 'pgsql',
                'host' => getenv('PG_TEST_HOST') ?: '127.0.0.1',
                'port' => (string) (getenv('PG_TEST_PORT') ?: '5432'),
                'database' => $database,
                'username' => getenv('PG_TEST_USER') ?: 'postgres',
                'password' => getenv('PG_TEST_PASSWORD') ?: '',
                'charset' => 'utf8',
                'prefix' => '',
                'prefix_indexes' => true,
                'search_path' => 'public',
                'sslmode' => getenv('PG_TEST_SSLMODE') ?: 'prefer',
            ],
        ]);

        $asli = config('database.default');
        config(['database.default' => 'pgsql_test']);
        DB::purge('pgsql_test');

        try {
            $this->artisan('octa:migrate', ['--force' => true])->assertSuccessful();
            // Aman dijalankan berulang (idempoten).
            $this->artisan('octa:migrate', ['--force' => true])->assertSuccessful();

            $this->assertTrue(Schema::connection('pgsql_test')->hasTable('settings'));
            $this->assertTrue(Schema::connection('pgsql_test')->hasTable('page_sections'));
            $this->assertTrue(Schema::connection('pgsql_test')->hasTable('sessions'));

            DB::connection('pgsql_test')->table('settings')->updateOrInsert(
                ['key' => 'uji_pg_'.uniqid()],
                ['group' => 'uji', 'value' => json_encode(['id' => 'a', 'en' => 'b'])],
            );
        } finally {
            config(['database.default' => $asli]);
            DB::purge('pgsql_test');
        }
    }
}
