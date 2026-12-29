<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Penghemat gambar unggahan admin (Tahap 7B / GEN-3).
 *
 * Gambar yang lebarnya lebih dari 1920 px dikecilkan proporsional menjadi
 * 1920 px (format tetap: JPG/PNG/WebP). Gambar yang sudah cukup kecil
 * disimpan apa adanya. Nama berkas selalu acak (hashName 40 karakter).
 */
class ImageOptimizer
{
    public const MAX_WIDTH = 1920;

    /**
     * Simpan file unggahan ke disk uploads, kecilkan bila lebih lebar dari 1920 px.
     */
    public static function store(UploadedFile $file, string $directory, ?string $disk = null): ?string
    {
        $disk ??= Media::diskName();

        $pathAsli = $file->getRealPath();

        if (! $pathAsli || ! is_file($pathAsli)) {
            return null;
        }

        $nama = $file->hashName();
        $path = trim($directory, '/').'/'.$nama;

        $bytes = self::bytes($pathAsli, (string) $file->getMimeType());

        Storage::disk($disk)->put($path, $bytes);

        return $path;
    }

    /**
     * Isi berkas (bytes) setelah dikecilkan bila perlu.
     */
    public static function bytes(string $pathAsli, string $mime): string
    {
        $asli = (string) file_get_contents($pathAsli);
        $ukuran = @getimagesize($pathAsli);

        if ($ukuran === false || (int) $ukuran[0] <= self::MAX_WIDTH || ! function_exists('imagecreatefromstring')) {
            return $asli;
        }

        $gambar = @imagecreatefromstring($asli);

        if ($gambar === false) {
            return $asli;
        }

        $lebar = imagesx($gambar);
        $tinggi = imagesy($gambar);
        $lebarBaru = self::MAX_WIDTH;
        $tinggiBaru = max(1, (int) round($tinggi * $lebarBaru / $lebar));

        $baru = imagecreatetruecolor($lebarBaru, $tinggiBaru);
        imagealphablending($baru, false);
        imagesavealpha($baru, true);
        imagecopyresampled($baru, $gambar, 0, 0, 0, 0, $lebarBaru, $tinggiBaru, $lebar, $tinggi);

        imagedestroy($gambar);

        ob_start();
        $berhasil = match ($mime) {
            'image/png' => imagepng($baru, null, 6),
            'image/webp' => function_exists('imagewebp') && imagewebp($baru, null, 85),
            default => imagejpeg($baru, null, 85),
        };
        $hasil = (string) ob_get_clean();

        imagedestroy($baru);

        return $berhasil && $hasil !== '' ? $hasil : $asli;
    }
}
