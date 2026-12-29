<?php

namespace App\Support;

use Illuminate\Support\ConfigurationUrlParser;
use RuntimeException;

/**
 * Pemeriksa konfigurasi penting untuk environment production (Tahap C).
 *
 * Dipanggil otomatis saat aplikasi berjalan dengan APP_ENV=production
 * (lihat AppServiceProvider), sehingga container gagal cepat dengan pesan
 * yang jelas daripada diam-diam memakai SQLite, penyimpanan sementara, atau
 * R2 tanpa kredensial.
 */
class ProductionConfig
{
    /**
     * Daftar masalah konfigurasi. Kosong berarti siap.
     *
     * @return array<int, string>
     */
    public static function problems(): array
    {
        $masalah = [];

        $key = (string) config('app.key', '');

        if ($key === '') {
            $masalah[] = 'APP_KEY belum diisi. Jalankan `php artisan key:generate --show` lalu isi APP_KEY di environment.';
        }

        if ((bool) config('app.debug', false)) {
            $masalah[] = 'APP_DEBUG harus false di production.';
        }

        $url = trim((string) config('app.url', ''));

        if ($url === '' || ! preg_match('#^https://#i', $url) || preg_match('#^https://(localhost|127\.0\.0\.1)(:|\b)#i', $url)) {
            $masalah[] = 'APP_URL harus berisi alamat publik HTTPS, mis. https://domain-anda.com (bukan http://localhost).';
        }

        $masalah = array_merge($masalah, self::databaseProblems());
        $masalah = array_merge($masalah, self::mediaProblems());

        $session = (string) config('session.driver', 'database');

        if ($session === 'array') {
            $masalah[] = 'SESSION_DRIVER tidak boleh "array" di production (sesi admin tidak akan bertahan).';
        }

        return $masalah;
    }

    /**
     * Gagal dengan pesan jelas bila ada masalah.
     */
    public static function assertValid(): void
    {
        $masalah = self::problems();

        if ($masalah === []) {
            return;
        }

        throw new RuntimeException(
            "Konfigurasi production belum lengkap/aman:\n- ".implode("\n- ", $masalah)
        );
    }

    /**
     * @return array<int, string>
     */
    protected static function databaseProblems(): array
    {
        $masalah = [];
        $koneksi = (string) config('database.default', 'sqlite');

        if ($koneksi === '' || $koneksi === 'sqlite') {
            $masalah[] = 'DB_CONNECTION masih SQLite. Production wajib memakai database permanen (PostgreSQL, MySQL, atau MariaDB); isi DB_CONNECTION=mysql|mariadb|pgsql (atau DB_URL).';

            return $masalah;
        }

        $config = config("database.connections.{$koneksi}");

        if (! is_array($config)) {
            $masalah[] = "Koneksi database \"{$koneksi}\" tidak dikenal di config/database.php.";

            return $masalah;
        }

        // Bila hanya mengisi DB_URL, uraikan dulu supaya pemeriksaan di bawah akurat.
        if (! empty($config['url'])) {
            try {
                $config = (new ConfigurationUrlParser)->parseConfiguration($config);
            } catch (\Throwable $e) {
                $masalah[] = "DB_URL tidak bisa dibaca: {$e->getMessage()}";

                return $masalah;
            }
        }

        foreach (['host' => 'DB_HOST', 'database' => 'DB_DATABASE', 'username' => 'DB_USERNAME', 'password' => 'DB_PASSWORD'] as $kolom => $namaEnv) {
            $nilai = $config[$kolom] ?? null;

            if (! is_string($nilai) || trim($nilai) === '') {
                $masalah[] = "{$namaEnv} (atau bagian yang sesuai di DB_URL) belum diisi untuk koneksi {$koneksi}.";
            }
        }

        return $masalah;
    }

    /**
     * @return array<int, string>
     */
    protected static function mediaProblems(): array
    {
        $masalah = [];
        $disk = (string) config('media.disk', 'uploads');

        if ($disk === '' || ! is_array(config("filesystems.disks.{$disk}"))) {
            $masalah[] = "MEDIA_DISK \"{$disk}\" tidak dikenal. Gunakan \"uploads\" (lokal/Persistent Disk) atau \"r2\".";

            return $masalah;
        }

        $config = config("filesystems.disks.{$disk}");
        $driver = $config['driver'] ?? null;

        if ($driver === 's3') {
            $wajib = [
                'key' => 'R2_ACCESS_KEY_ID',
                'secret' => 'R2_SECRET_ACCESS_KEY',
                'bucket' => 'R2_BUCKET',
                'endpoint' => 'R2_ENDPOINT',
                'url' => 'R2_PUBLIC_URL',
            ];

            foreach ($wajib as $kolom => $namaEnv) {
                if (! is_string($config[$kolom] ?? null) || trim((string) $config[$kolom]) === '') {
                    $masalah[] = "MEDIA_DISK={$disk} tetapi {$namaEnv} belum diisi.";
                }
            }

            if (is_string($config['url'] ?? null) && $config['url'] !== '' && ! preg_match('#^https?://#i', (string) $config['url'])) {
                $masalah[] = 'R2_PUBLIC_URL harus berupa alamat lengkap diawali https:// (mis. https://media.domain-anda.com atau https://pub-xxxx.r2.dev).';
            }

            return $masalah;
        }

        // Penyimpanan lokal (uploads / Render Persistent Disk): folder harus bisa ditulis.
        if ($driver === 'local') {
            $root = (string) ($config['root'] ?? '');

            if ($root === '') {
                $masalah[] = "Folder media lokal (UPLOADS_ROOT) untuk disk \"{$disk}\" belum diatur.";
            } elseif (is_dir($root)) {
                if (! is_writable($root)) {
                    $masalah[] = "Folder media {$root} tidak bisa ditulis oleh aplikasi (perbaiki izin folder / UPLOADS_ROOT).";
                }
            } elseif (! is_writable(dirname($root))) {
                $masalah[] = "Folder media {$root} belum ada dan folder induknya tidak bisa ditulis (buat folder atau perbaiki izin / UPLOADS_ROOT).";
            }
        }

        return $masalah;
    }
}
