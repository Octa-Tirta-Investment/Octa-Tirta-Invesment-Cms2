<?php

namespace App\Support;

/**
 * Pembentuk tautan & normalisasi data kontak (Tahap 6A).
 *
 * Semua tautan kontak di website (footer, halaman Hubungi Kami) dibuat dari
 * sini supaya nomor WhatsApp selalu memakai format internasional 62812... .
 */
class Contacts
{
    /**
     * Normalkan nomor WhatsApp Indonesia ke format 62... (tanpa +, spasi, tanda hubung).
     *
     * Contoh: "0815-188-4883" -> "628151884883", "+62 815 188 4883" -> "628151884883".
     * Mengembalikan null bila nomor tidak mirip nomor seluler Indonesia.
     */
    public static function normalizeWhatsApp(?string $input): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $input) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '62')) {
            $normalized = $digits;
        } elseif (str_starts_with($digits, '0')) {
            $normalized = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $normalized = '62'.$digits;
        } else {
            $normalized = $digits;
        }

        // Seluler Indonesia: 62 8xx, panjang total 10-14 angka.
        if (! preg_match('/^628\d{7,11}$/', $normalized)) {
            return null;
        }

        return $normalized;
    }

    /**
     * Alamat wa.me dari nomor apa pun (dinormalkan dulu); null bila tidak ada.
     */
    public static function whatsappLink(?string $number): ?string
    {
        $normalized = self::normalizeWhatsApp($number);

        return $normalized ? 'https://wa.me/'.$normalized : null;
    }

    /**
     * Tautan email memakai Gmail compose seperti website lama; null bila kosong.
     */
    public static function emailLink(?string $email): ?string
    {
        $email = trim((string) $email);

        if ($email === '') {
            return null;
        }

        // "@" dibiarkan apa adanya supaya sama dengan website lama.
        return 'https://mail.google.com/mail/?view=cm&fs=1&to='.str_replace('%40', '@', rawurlencode($email));
    }

    /**
     * URL YouTube yang sudah dirapikan; null bila kosong (tombol disembunyikan).
     */
    public static function youtubeUrl(?string $url): ?string
    {
        return self::validHttpUrl($url);
    }

    /**
     * Daftar media sosial yang bisa diatur admin: kunci setting => label.
     *
     * @var array<string, string>
     */
    public const SOCIALS = [
        'instagram' => 'Instagram',
        'facebook' => 'Facebook',
        'linkedin' => 'LinkedIn',
        'youtube' => 'YouTube',
        'tiktok' => 'TikTok',
        'whatsapp' => 'WhatsApp',
    ];

    /**
     * URL http/https yang valid (tanpa spasi, host ada). Selain itu null,
     * sehingga javascript:, data:, dan teks sembarang tidak pernah tampil.
     */
    public static function validHttpUrl(?string $url): ?string
    {
        $url = trim((string) $url);

        if ($url === '' || preg_match('/\s/', $url)) {
            return null;
        }

        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = (string) parse_url($url, PHP_URL_HOST);

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return null;
        }

        return $url;
    }

    /**
     * Daftar tautan media sosial yang terisi dan valid, urut sesuai SOCIALS.
     * Platform yang kosong/tidak valid tidak ditampilkan ikonnya.
     *
     * @param  array<string, mixed>  $values  kunci platform => URL (atau nomor WA)
     * @return array<int, array{key: string, label: string, url: string}>
     */
    public static function socialLinks(array $values): array
    {
        $hasil = [];

        foreach (self::SOCIALS as $key => $label) {
            $url = $values[$key] ?? null;

            if ($key === 'whatsapp' && filled($url)) {
                $url = str_starts_with((string) $url, 'http')
                    ? $url
                    : self::whatsappLink(is_string($url) ? $url : null);
            }

            $valid = self::validHttpUrl(is_string($url) ? $url : null);

            if ($valid !== null) {
                $hasil[] = ['key' => $key, 'label' => $label, 'url' => $valid];
            }
        }

        return $hasil;
    }

    /**
     * Whitelist host Google Maps untuk tautan berbagi ("Buka Lokasi").
     *
     * @var array<int, string>
     */
    private const MAPS_HOSTS = [
        'google.com',
        'www.google.com',
        'maps.google.com',
        'google.co.id',
        'www.google.co.id',
        'maps.google.co.id',
        'maps.app.goo.gl',
        'goo.gl',
    ];

    /**
     * Whitelist host iframe embed Google Maps.
     *
     * @var array<int, string>
     */
    private const MAPS_EMBED_HOSTS = [
        'www.google.com',
        'google.com',
        'maps.google.com',
        'www.google.co.id',
        'google.co.id',
        'maps.google.co.id',
    ];

    /**
     * URL Google Maps (tautan berbagi/lokasi) yang valid; null bila bukan
     * http/https atau bukan domain Google Maps yang dikenal.
     */
    public static function googleMapsUrl(?string $url): ?string
    {
        $url = self::validHttpUrl($url);

        if ($url === null) {
            return null;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return in_array($host, self::MAPS_HOSTS, true) ? $url : null;
    }

    /**
     * URL embed Google Maps yang valid dan aman untuk atribut src iframe.
     *
     * Hanya https, domain whitelist, dan path /maps/embed... . HTML iframe
     * utuh yang ditempel admin ke kolom ini ditolak (bukan URL valid).
     */
    public static function googleMapsEmbedUrl(?string $url): ?string
    {
        $url = self::validHttpUrl($url);

        if ($url === null) {
            return null;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = (string) parse_url($url, PHP_URL_PATH);

        if ($scheme !== 'https' || ! in_array($host, self::MAPS_EMBED_HOSTS, true)) {
            return null;
        }

        return preg_match('#^/maps/embed(?:/|$)#', $path) === 1 ? $url : null;
    }
}
