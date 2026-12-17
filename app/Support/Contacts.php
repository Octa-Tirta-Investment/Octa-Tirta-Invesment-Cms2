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
        $url = trim((string) $url);

        return $url === '' ? null : $url;
    }
}
