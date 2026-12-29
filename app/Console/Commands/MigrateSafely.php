<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Menjalankan `migrate --force` di bawah kunci database bersama.
 *
 * Mencegah dua instance container (mis. Render deploy/restart atau scaling)
 * menjalankan migrasi bersamaan. PostgreSQL memakai advisory lock, MariaDB/
 * MySQL memakai GET_LOCK. SQLite (tes/development) langsung menjalankan migrasi.
 */
class MigrateSafely extends Command
{
    protected $signature = 'octa:migrate {--force : Jalankan tanpa konfirmasi (wajib untuk production)}';

    protected $description = 'Jalankan migrasi database dengan kunci bersama agar aman untuk banyak instance';

    private const LOCK_WAIT_SECONDS = 120;

    public function handle(): int
    {
        if (! $this->option('force') && $this->laravel->environment('production')) {
            $this->error('Gunakan --force di production (atau jalankan lewat start.sh).');

            return self::FAILURE;
        }

        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $locked = false;

        try {
            if ($driver === 'pgsql') {
                $batas = time() + self::LOCK_WAIT_SECONDS;

                do {
                    $hasil = $connection->selectOne('select pg_try_advisory_lock(?, ?) as locked', [718281, 828459]);
                    $locked = (bool) ($hasil->locked ?? false);

                    if ($locked) {
                        break;
                    }

                    sleep(1);
                } while (time() < $batas);
            } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
                $hasil = $connection->selectOne('select get_lock(?, ?) as locked', ['octa_cms_migrate', self::LOCK_WAIT_SECONDS]);
                $locked = (int) ($hasil->locked ?? 0) === 1;
            } else {
                // SQLite lokal: satu proses, tidak perlu kunci lintas instance.
                $locked = true;
            }

            if (! $locked) {
                $this->error('Gagal mendapatkan kunci migrasi dalam '.self::LOCK_WAIT_SECONDS.' detik. Instance lain mungkin sedang bermigrasi; coba lagi setelah selesai.');

                return self::FAILURE;
            }

            $this->info('Menjalankan migrasi database (terkunci aman untuk multi-instance)...');

            $exitCode = Artisan::call('migrate', ['--force' => true]);

            $this->output->write(Artisan::output());

            return $exitCode;
        } catch (Throwable $e) {
            $this->error('Migrasi gagal: '.$e->getMessage());

            return self::FAILURE;
        } finally {
            if ($locked) {
                try {
                    if ($driver === 'pgsql') {
                        $connection->select('select pg_advisory_unlock(?, ?)', [718281, 828459]);
                    } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
                        $connection->select('select release_lock(?)', ['octa_cms_migrate']);
                    }
                } catch (Throwable) {
                    // Koneksi mungkin sudah tertutup; kunci session ikut lepas.
                }
            }
        }
    }
}
