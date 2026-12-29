<?php

namespace App\Console\Commands;

use App\Support\ProductionConfig;
use Illuminate\Console\Command;

/**
 * Pemeriksaan konfigurasi production (dipakai start.sh sebelum container jalan
 * dan bisa dijalankan manual: php artisan octa:config-check).
 */
class ConfigCheck extends Command
{
    protected $signature = 'octa:config-check';

    protected $description = 'Periksa konfigurasi production penting (APP_KEY, APP_URL, database, media/R2, sesi) dan gagal dengan pesan jelas bila belum lengkap';

    public function handle(): int
    {
        $masalah = ProductionConfig::problems();

        if ($masalah === []) {
            $this->info('Konfigurasi production lengkap: database permanen, media, dan sesi siap.');

            return self::SUCCESS;
        }

        $this->error('Konfigurasi production belum lengkap/aman:');

        foreach ($masalah as $satu) {
            $this->line(' - '.$satu);
        }

        return self::FAILURE;
    }
}
