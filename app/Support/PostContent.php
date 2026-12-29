<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Pembersih HTML dari editor teks kaya (docs/prd.md §7 "sanitasi HTML").
 *
 * Dipakai saat konten ditampilkan di halaman publik, BUKAN saat disimpan:
 * HTML asli dari admin tetap utuh di database, lalu dibersihkan setiap kali
 * ditampilkan supaya skrip/atribut berbahaya (script, onerror, javascript:)
 * tidak ikut tampil, sementara elemen yang memang dipakai editor — judul,
 * daftar, tautan, tabel, gambar, kutipan — tetap ada.
 */
class PostContent
{
    /**
     * Bersihkan HTML untuk ditampilkan. Null/kosong menjadi string kosong.
     */
    public static function render(?string $html): string
    {
        $html = trim((string) $html);

        if ($html === '') {
            return '';
        }

        $bersih = self::sanitizer()->sanitize($html);

        // Tabel dibungkus wadah tersendiri supaya bisa digeser ke samping di
        // layar sempit tanpa melebarkan halaman (lihat css-blog .post-table).
        return Media::rewriteLegacyUrls(str_replace(
            ['<table', '</table>'],
            ['<div class="post-table"><table', '</table></div>'],
            $bersih,
        ));
    }

    /**
     * Teks polos tanpa tag (untuk ringkasan otomatis dan meta deskripsi).
     */
    public static function plain(?string $html): string
    {
        $bersih = self::render($html);
        $teks = html_entity_decode(strip_tags($bersih), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $teks));
    }

    public static function sanitizer(): HtmlSanitizer
    {
        return new HtmlSanitizer(static::config());
    }

    /**
     * Daftar putih elemen: semua elemen aman standar (p, h1-h6, ul, ol, li,
     * table/thead/tbody/tfoot/tr/th/td, a, strong, em, u, s, sub, sup, br,
     * blockquote, pre, code, figure, figcaption, hr, img, span, div, ...),
     * plus tautan dan gambar relatif (alamat internal dan /uploads).
     */
    public static function config(): HtmlSanitizerConfig
    {
        return (new HtmlSanitizerConfig)
            ->allowSafeElements()
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowMediaSchemes(['http', 'https'])
            // Tautan ke tab baru jangan membawa jendela pembuka (tabnabbing).
            ->forceAttribute('a', 'rel', 'noopener noreferrer');
    }
}
