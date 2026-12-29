<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Pintu tunggal media website (Tahap C).
 *
 * Semua unggahan, pratinjau admin, dan URL media memakai disk aktif yang
 * dipilih lewat MEDIA_DISK (config media.disk):
 * - "uploads": lokal (public/uploads atau UPLOADS_ROOT / Render Persistent Disk)
 * - "r2": Cloudflare R2 kompatibel S3 (R2_PUBLIC_URL)
 *
 * Path yang disimpan di database selalu relatif terhadap disk (mis.
 * "legacy/logo-white.png", "posts/abc.png"), sehingga pindah dari lokal ke R2
 * tidak perlu mengubah data.
 */
class Media
{
    /**
     * Gambar pengganti bila media tidak ditemukan (dipakai di sisi browser
     * lewat handler onerror di layout publik dan bisa dipakai server-side).
     */
    public const PLACEHOLDER = 'images/media-placeholder.svg';

    /**
     * Nama disk aktif (config media.disk).
     */
    public static function diskName(): string
    {
        $disk = config('media.disk', 'uploads');

        return is_string($disk) && trim($disk) !== '' ? trim($disk) : 'uploads';
    }

    /**
     * Instance disk aktif (atau disk tertentu bila disebut).
     */
    public static function disk(?string $name = null): Filesystem
    {
        return Storage::disk($name ?? static::diskName());
    }

    /**
     * Apakah disk aktif adalah penyimpanan lokal (bukan R2/S3)?
     */
    public static function isLocal(?string $disk = null): bool
    {
        $nama = $disk ?? static::diskName();

        if ($nama === 'uploads') {
            return true;
        }

        return config("filesystems.disks.{$nama}.driver", 'local') === 'local';
    }

    /**
     * Rapikan path relatif media: buang garis miring awal dan awalan "uploads/".
     * URL absolut (http/https/data) dikembalikan apa adanya.
     */
    public static function normalize(?string $path): ?string
    {
        if (! is_string($path)) {
            return null;
        }

        $path = trim($path);

        if ($path === '') {
            return null;
        }

        if (self::isAbsoluteUrl($path)) {
            return $path;
        }

        $path = str_replace('\\', '/', $path);
        $path = ltrim($path, '/');

        if (str_starts_with($path, 'uploads/')) {
            $path = substr($path, strlen('uploads/'));
        }

        return $path === '' ? null : $path;
    }

    public static function isAbsoluteUrl(string $value): bool
    {
        return (bool) preg_match('#^(https?:)?//#i', $value) || str_starts_with($value, 'data:');
    }

    /**
     * URL publik sebuah media di disk aktif.
     *
     * @param  string|null  $fallback  URL/path pengganti bila path kosong.
     * @param  bool  $checkExists  Bila true, media yang berkasnya tidak ada di disk
     *                             diganti fallback (dipakai untuk pratinjau/server-side).
     */
    public static function url(?string $path, ?string $fallback = null, bool $checkExists = false): ?string
    {
        $pengganti = static fn (): ?string => $fallback !== null ? static::resolveFallback($fallback) : null;

        if ($path === null || trim($path) === '') {
            return $pengganti();
        }

        $path = trim($path);

        if (self::isAbsoluteUrl($path)) {
            return $path;
        }

        $rel = self::normalize($path);

        if ($rel === null) {
            return $pengganti();
        }

        if ($checkExists && ! static::exists($rel)) {
            return $pengganti();
        }

        try {
            $disk = static::disk();

            if (static::isLocal()) {
                $base = rtrim((string) config('filesystems.disks.'.static::diskName().'.url', '/uploads'), '/');

                if (preg_match('#^https?://#i', $base)) {
                    return $base.'/'.ltrim($rel, '/');
                }

                return asset(ltrim($base, '/').'/'.ltrim($rel, '/'));
            }

            return $disk->url($rel);
        } catch (Throwable) {
            return $pengganti();
        }
    }

    protected static function resolveFallback(string $fallback): string
    {
        if (self::isAbsoluteUrl($fallback)) {
            return $fallback;
        }

        return asset(ltrim($fallback, '/'));
    }

    /**
     * URL media atau gambar pengganti bila path kosong.
     */
    public static function urlOrPlaceholder(?string $path): string
    {
        return static::url($path, self::PLACEHOLDER, true) ?? asset(self::PLACEHOLDER);
    }

    /**
     * Apakah berkas ada di disk aktif? (Aman bila disk belum dikonfigurasi.)
     */
    public static function exists(?string $path): bool
    {
        $rel = self::normalize($path);

        if ($rel === null || self::isAbsoluteUrl($rel)) {
            return false;
        }

        try {
            return static::disk()->exists($rel);
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * URL gambar pengganti (aset statis di public/images).
     */
    public static function placeholderUrl(): string
    {
        return asset(self::PLACEHOLDER);
    }

    /**
     * Tulis ulang tautan lama "/uploads/..." di HTML (mis. isi artikel yang
     * tersimpan sebelum pindah ke R2) menjadi URL disk aktif. Saat disk lokal,
     * HTML dibiarkan apa adanya supaya kompatibel penuh dengan data lama.
     */
    public static function rewriteLegacyUrls(string $html): string
    {
        if ($html === '' || static::isLocal()) {
            return $html;
        }

        return (string) preg_replace_callback(
            '/\b(src|href|poster|data-src)=(["\'])([^"\']*\/uploads\/[^"\']*)\2/i',
            static function (array $cocok): string {
                $url = html_entity_decode($cocok[3], ENT_QUOTES | ENT_HTML5, 'UTF-8');

                if (! preg_match('#^(?:https?://[^/]+)?/uploads/([^?\#]+)([?\#].*)?$#i', $url, $bagian)) {
                    return $cocok[0];
                }

                $baru = static::url(rawurldecode($bagian[1]));

                if ($baru === null) {
                    return $cocok[0];
                }

                $baru .= $bagian[2] ?? '';
                $kutip = $cocok[2];

                return $cocok[1].'='.$kutip.htmlspecialchars($baru, ENT_QUOTES | ENT_HTML5, 'UTF-8').$kutip;
            },
            $html,
        );
    }
}
