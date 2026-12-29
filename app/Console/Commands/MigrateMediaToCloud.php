<?php

namespace App\Console\Commands;

use App\Support\Media;
use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\Filesystem;
use Throwable;

/**
 * Salin media lama dari disk lokal (default "uploads") ke disk aktif (mis. R2).
 *
 * Perintah ini TIDAK pernah dijalankan otomatis saat deploy. Jalankan manual
 * setelah MEDIA_DISK=r2 dan kredensial R2 terisi:
 *
 *   php artisan octa:media-migrate --dry-run
 *   php artisan octa:media-migrate
 *
 * Aturan aman:
 * - berkas sumber tidak pernah dihapus;
 * - berkas yang sudah ada di tujuan dengan isi sama dilewati (idempoten);
 * - berkas tujuan yang isinya berbeda tidak ditimpa kecuali memakai --force;
 * - setiap salinan diverifikasi (ada di tujuan, ukuran dan MD5 sama).
 */
class MigrateMediaToCloud extends Command
{
    protected $signature = 'octa:media-migrate
        {--dry-run : Tampilkan rencana tanpa menyalin apa pun}
        {--source= : Nama disk sumber (default config media.source_disk / uploads)}
        {--disk= : Nama disk tujuan (default disk media aktif)}
        {--force : Timpa berkas tujuan yang isinya berbeda dari sumber}';

    protected $description = 'Salin media lama dari penyimpanan lokal ke disk media aktif (R2/S3) dengan verifikasi, tanpa menghapus sumber';

    public function handle(): int
    {
        $sourceName = (string) ($this->option('source') ?: config('media.source_disk', 'uploads'));
        $targetName = (string) ($this->option('disk') ?: Media::diskName());
        $dryRun = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');

        if ($sourceName === $targetName) {
            $this->error("Disk sumber dan tujuan sama ({$sourceName}). Tidak ada yang perlu dipindahkan. Pilih --disk=r2 atau ubah MEDIA_DISK.");

            return self::FAILURE;
        }

        if (Media::isLocal($targetName)) {
            $this->error("Disk tujuan \"{$targetName}\" masih penyimpanan lokal. Migrasi hanya untuk tujuan penyimpanan awan (mis. MEDIA_DISK=r2).");

            return self::FAILURE;
        }

        try {
            $source = Media::disk($sourceName);
            $target = Media::disk($targetName);
        } catch (Throwable $e) {
            $this->error('Gagal membuka disk: '.$e->getMessage());

            return self::FAILURE;
        }

        // Cek koneksi tujuan lebih awal supaya kesalahan konfigurasi R2 cepat terlihat.
        try {
            $target->files();
        } catch (Throwable $e) {
            $this->error("Tidak bisa membaca disk tujuan \"{$targetName}\": ".$e->getMessage());

            return self::FAILURE;
        }

        try {
            $files = $source->allFiles();
        } catch (Throwable $e) {
            $this->error("Tidak bisa membaca disk sumber \"{$sourceName}\": ".$e->getMessage());

            return self::FAILURE;
        }

        sort($files);

        $this->info(($dryRun ? '[DRY-RUN] ' : '')."Migrasi media: {$sourceName} -> {$targetName}");
        $this->line('Jumlah berkas sumber: '.count($files));
        $this->newLine();

        $dipindah = 0;
        $dilewati = 0;
        $konflik = 0;
        $gagal = 0;

        foreach ($files as $path) {
            $path = ltrim(str_replace('\\', '/', $path), '/');

            if ($path === '' || str_starts_with($path, '.') || str_contains($path, '/.')) {
                continue;
            }

            try {
                $sumberPath = $this->localPath($sourceName, $source, $path);
                $ukuranSumber = $source->size($path);
                $md5Sumber = $this->md5($source, $path);

                if ($target->exists($path)) {
                    $ukuranTarget = $target->size($path);
                    $md5Target = $this->md5($target, $path);

                    if ($ukuranSumber === $ukuranTarget && $md5Sumber === $md5Target) {
                        $dilewati++;
                        $this->line("  [SAMA]    {$path}");

                        continue;
                    }

                    if (! $force) {
                        $konflik++;
                        $this->warn("  [KONFLIK] {$path} (sudah ada di tujuan dengan isi berbeda; pakai --force untuk menimpa)");

                        continue;
                    }
                }

                if ($dryRun) {
                    $dipindah++;
                    $this->line('  ['.($target->exists($path) ? 'TIMPA' : 'SALIN')."]   {$path}");

                    continue;
                }

                $stream = $sumberPath !== null ? fopen($sumberPath, 'rb') : $source->readStream($path);

                if ($stream === false || $stream === null) {
                    throw new \RuntimeException('Gagal membaca berkas sumber.');
                }

                try {
                    $ok = $target->put($path, $stream);
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }

                if ($ok === false) {
                    throw new \RuntimeException('Penulisan ke disk tujuan gagal.');
                }

                // Verifikasi transfer: berkas ada, ukuran sama, dan isi (MD5) sama.
                if (! $target->exists($path)) {
                    throw new \RuntimeException('Verifikasi gagal: berkas tidak ada di tujuan.');
                }

                if ($target->size($path) !== $ukuranSumber) {
                    throw new \RuntimeException('Verifikasi gagal: ukuran berkas di tujuan berbeda.');
                }

                if ($this->md5($target, $path) !== $md5Sumber) {
                    throw new \RuntimeException('Verifikasi gagal: isi berkas di tujuan berbeda (MD5).');
                }

                $dipindah++;
                $this->line("  [OK]      {$path}");
            } catch (Throwable $e) {
                $gagal++;
                $this->error("  [GAGAL]   {$path}: ".$e->getMessage());
            }
        }

        $this->newLine();
        $this->info(($dryRun ? '[DRY-RUN] ' : '')."Selesai. Disalin/ditimpa: {$dipindah}, sudah sama (dilewati): {$dilewati}, konflik: {$konflik}, gagal: {$gagal}.");

        if ($dryRun) {
            $this->line('Tidak ada berkas yang diubah karena mode --dry-run.');
        } else {
            $this->line('Berkas sumber tidak dihapus. Periksa website sebelum menghapus penyimpanan lama.');
        }

        return $gagal > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Path lokal bila disk sumber lokal (menghindari salinan stream ganda).
     */
    protected function localPath(string $diskName, Filesystem $disk, string $path): ?string
    {
        if (! Media::isLocal($diskName)) {
            return null;
        }

        try {
            $lokal = method_exists($disk, 'path') ? $disk->path($path) : null;

            return is_string($lokal) && is_file($lokal) ? $lokal : null;
        } catch (Throwable) {
            return null;
        }
    }

    protected function md5(Filesystem $disk, string $path): string
    {
        $stream = $disk->readStream($path);

        if ($stream === false || $stream === null) {
            throw new \RuntimeException('Gagal membaca berkas untuk verifikasi.');
        }

        try {
            $hash = hash_init('md5');
            hash_update_stream($hash, $stream);

            return hash_final($hash);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }
}
