<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        $this->pastikanDatabaseUjiAman();

        parent::setUp();

        $this->pastikanDatabaseUjiAmanSesuaiKonfigurasi();
    }

    /**
     * Pengaman sebelum aplikasi boot: tes hanya boleh memakai SQLite :memory:
     * atau database uji yang namanya berakhiran _test. Dengan begitu database
     * kerja tidak pernah tersentuh, termasuk saat RefreshDatabase menjalankan
     * migrasi.
     */
    protected function pastikanDatabaseUjiAman(): void
    {
        $database = $_ENV['DB_DATABASE'] ?? $_SERVER['DB_DATABASE'] ?? getenv('DB_DATABASE');

        if ($database === false || $database === null || $database === '') {
            throw new RuntimeException(
                'Tes dihentikan: DB_DATABASE belum ditentukan. Gunakan SQLite :memory: '
                .'atau database uji yang berakhiran _test.'
            );
        }

        $this->pastikanNamaDatabaseAman((string) $database);
    }

    /**
     * Pengaman kedua setelah aplikasi boot, membaca konfigurasi koneksi aktif.
     */
    protected function pastikanDatabaseUjiAmanSesuaiKonfigurasi(): void
    {
        $koneksi = (string) config('database.default');
        $database = config("database.connections.{$koneksi}.database");

        if (! is_string($database) || $database === '') {
            throw new RuntimeException(
                "Tes dihentikan: database untuk koneksi [{$koneksi}] belum ditentukan."
            );
        }

        $this->pastikanNamaDatabaseAman($database);
    }

    protected function pastikanNamaDatabaseAman(string $database): void
    {
        if ($database !== ':memory:' && ! str_ends_with($database, '_test')) {
            throw new RuntimeException(
                "Tes dihentikan: database [{$database}] tidak aman. "
                .'Gunakan SQLite :memory: atau database uji yang berakhiran _test.'
            );
        }
    }
}
