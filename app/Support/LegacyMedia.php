<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Menyalin media website lama ke disk "uploads" dengan nama file yang aman.
 *
 * Nama file dibuat tetap (deterministik) supaya seeder bisa dijalankan ulang
 * tanpa menggandakan file: "Images/Card/t3.png" -> "legacy/card-t3.png".
 */
class LegacyMedia
{
    private const EKSTENSI_MEDIA = ['png', 'jpg', 'jpeg', 'webp', 'svg', 'ico', 'gif', 'mp4', 'mp3', 'm4a', 'mpeg'];

    /**
     * Folder sumber website lama.
     */
    public static function root(): string
    {
        $configured = (string) config('octa.legacy_path');

        if (is_file($configured.'/index.html')) {
            return $configured;
        }

        $induk = dirname(base_path());

        if (is_file($induk.'/index.html')) {
            return $induk;
        }

        throw new RuntimeException(
            'Folder website lama tidak ditemukan. Isi folder legacy/ dengan file website lama '
            .'(minimal index.html dan Images/), atau isi LEGACY_PATH di .env. '
            ."Dicari di: {$configured} dan {$induk}"
        );
    }

    /**
     * Apakah string ini sebuah path media dari website lama.
     */
    public static function isMedia(mixed $value): bool
    {
        if (! is_string($value) || $value === '') {
            return false;
        }

        $ext = strtolower(pathinfo($value, PATHINFO_EXTENSION));

        return in_array($ext, self::EKSTENSI_MEDIA, true);
    }

    /**
     * Nama file aman untuk sebuah path media legacy, mis. "legacy/card-1.jpeg".
     */
    public static function targetName(string $legacyRelative): string
    {
        $normal = str_replace('\\', '/', $legacyRelative);
        $base = basename($normal);
        $lower = strtolower($base);

        $prefix = '';
        if (str_contains($normal, '/Card/')) {
            $prefix = 'card-';
        } elseif (str_contains($normal, '/mitra/')) {
            $prefix = 'mitra-';
        }

        $name = preg_replace('/[^a-z0-9.]+/', '-', $lower) ?? $lower;
        $name = preg_replace('/-+/', '-', $name) ?? $name;
        $name = preg_replace('/-*\.-*/', '.', $name) ?? $name;
        $name = trim($name, '-.');

        return 'legacy/'.$prefix.$name;
    }

    /**
     * Salin file media legacy ke disk uploads (kalau belum ada) dan kembalikan path relatif di disk.
     */
    public static function copy(string $legacyRelative): string
    {
        $source = self::root().'/'.ltrim(str_replace('\\', '/', $legacyRelative), '/');

        if (! is_file($source)) {
            throw new RuntimeException("File media tidak ada di website lama: {$legacyRelative}");
        }

        $target = self::targetName($legacyRelative);
        $disk = Storage::disk('uploads');

        if (! $disk->exists($target)) {
            $stream = fopen($source, 'r');

            if ($stream === false) {
                throw new RuntimeException("Gagal membaca file media: {$source}");
            }

            try {
                $disk->put($target, $stream);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        }

        return $target;
    }

    /**
     * Ganti semua nilai "media" di dalam array data dengan path di disk uploads.
     * Dipakai untuk data JSON bersarang (slides, blocks, cards, items).
     *
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    public static function rewriteMedia(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = self::rewriteMedia($value);
            } elseif ($key === 'media' && self::isMedia($value)) {
                $data[$key] = self::copy($value);
            }
        }

        return $data;
    }
}
