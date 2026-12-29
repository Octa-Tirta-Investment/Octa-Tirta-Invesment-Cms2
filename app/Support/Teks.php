<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Teks/label antarmuka website yang bisa diubah admin lewat menu
 * "Teks Website" (Tahap 6B). Disimpan di tabel settings (grup "teks",
 * kunci "teks_..."), dwibahasa ID/EN dengan fallback ke Indonesia.
 *
 * Kalau baris di database belum ada (mis. tes tanpa seeder), dipakai
 * nilai bawaan di DEFAULTS di bawah ini.
 */
class Teks
{
    /**
     * Nilai bawaan tiap label: [kunci => ['id' => ..., 'en' => ...]].
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const DEFAULTS = [
        // Umum & navigasi
        'umum.bahasa' => ['id' => 'Bahasa:', 'en' => 'Language:'],
        'umum.bahasa_kode_id' => ['id' => 'ID', 'en' => 'ID'],
        'umum.bahasa_kode_en' => ['id' => 'EN', 'en' => 'EN'],
        'umum.bahasa_nama_id' => ['id' => 'Indonesia', 'en' => 'Indonesia'],
        'umum.bahasa_nama_en' => ['id' => 'English', 'en' => 'English'],
        'umum.telp' => ['id' => 'Tel:', 'en' => 'Tel:'],
        'umum.sertifikat' => ['id' => 'Sertifikat', 'en' => 'Certificate'],

        // Footer
        'footer.tautan_cepat' => ['id' => 'Tautan Cepat', 'en' => 'Quick Links'],
        'footer.layanan' => ['id' => 'Layanan', 'en' => 'Services'],
        'footer.kontak' => ['id' => 'Hubungi Kami', 'en' => 'Contact Us'],

        // Beranda
        'beranda.gambar_1' => ['id' => 'Gambar 1', 'en' => 'Image 1'],
        'beranda.gambar_2' => ['id' => 'Gambar 2', 'en' => 'Image 2'],

        // Blog & artikel (halaman /blog memakai tampilan blog.html lama, jadi tidak ada
        // label tab/pencarian; yang tersisa hanya label tipe untuk halaman detail).
        'blog.artikel' => ['id' => 'Artikel', 'en' => 'Article'],
        'blog.blog' => ['id' => 'Blog', 'en' => 'Blog'],
        'blog.baca_selengkapnya' => ['id' => 'Baca selengkapnya', 'en' => 'Read more'],
        'blog.kosong_judul' => ['id' => 'Belum ada tulisan', 'en' => 'No posts yet'],
        'blog.kosong_teks' => [
            'id' => 'Belum ada tulisan yang terbit. Silakan kembali lagi nanti.',
            'en' => 'There are no published posts yet. Please check back later.',
        ],
        'blog.tidak_ditemukan_judul' => ['id' => 'Tulisan tidak ditemukan', 'en' => 'No posts found'],
        'blog.tidak_ditemukan_teks' => [
            'id' => 'Tidak ada tulisan yang cocok dengan pencarian atau filter ini.',
            'en' => 'No posts match this search or filter.',
        ],
        'blog.hapus_filter' => ['id' => 'Hapus filter', 'en' => 'Clear filters'],
        'blog.navigasi_halaman' => ['id' => 'Navigasi halaman', 'en' => 'Pagination'],
        'blog.sebelumnya' => ['id' => 'Sebelumnya', 'en' => 'Previous'],
        'blog.berikutnya' => ['id' => 'Berikutnya', 'en' => 'Next'],
        'blog.halaman_nomor' => ['id' => 'Halaman :nomor', 'en' => 'Page :nomor'],
        'blog.halaman_ini_dari' => ['id' => 'Halaman :ini dari :total', 'en' => 'Page :ini of :total'],
        'blog.artikel_terkait' => ['id' => 'Artikel terkait', 'en' => 'Related articles'],
        'blog.pratinjau' => ['id' => 'Pratinjau', 'en' => 'Preview'],
        'blog.pratinjau_teks' => [
            'id' => 'Tulisan ini belum terbit; hanya admin yang sedang login yang bisa melihatnya.',
            'en' => 'This post is not published yet; only a logged-in admin can view it.',
        ],
        'blog.status' => ['id' => 'Status', 'en' => 'Status'],
        'blog.ubah_di_admin' => ['id' => 'ubah di admin', 'en' => 'edit in admin'],
        'blog.kembali' => ['id' => 'Kembali ke daftar tulisan', 'en' => 'Back to post list'],
        'blog.draf' => ['id' => 'Draf', 'en' => 'Draft'],
        'blog.terjadwal' => ['id' => 'Terjadwal', 'en' => 'Scheduled'],
        'blog.terbit' => ['id' => 'Terbit', 'en' => 'Published'],

        // Layanan & portofolio
        'layanan.kosong' => ['id' => 'Belum ada layanan yang ditampilkan.', 'en' => 'No services to display yet.'],
        'portofolio.kosong' => ['id' => 'Belum ada proyek yang ditampilkan.', 'en' => 'No projects to display yet.'],
        'portofolio.kembali' => ['id' => 'Kembali ke Portofolio', 'en' => 'Back to Portfolio'],

        // Halaman galat
        'galat.403_judul' => ['id' => 'Akses ditolak', 'en' => 'Access denied'],
        'galat.403_teks' => [
            'id' => 'Anda tidak punya izin untuk membuka halaman ini.',
            'en' => 'You do not have permission to open this page.',
        ],
        'galat.404_judul' => ['id' => 'Halaman tidak ditemukan', 'en' => 'Page not found'],
        'galat.404_teks' => [
            'id' => 'Halaman yang Anda cari tidak ada atau sudah dipindahkan.',
            'en' => 'The page you are looking for does not exist or has been moved.',
        ],
        'galat.kembali' => ['id' => 'Kembali ke Beranda', 'en' => 'Back to Home'],
    ];

    /**
     * Nama ramah untuk halaman admin Teks Website.
     *
     * @var array<string, string>
     */
    public const LABELS = [
        'umum.bahasa' => 'Teks "Bahasa:" di menu HP',
        'umum.bahasa_kode_id' => 'Tombol bahasa Indonesia di menu atas (singkat, mis. "ID")',
        'umum.bahasa_kode_en' => 'Tombol bahasa Inggris di menu atas (singkat, mis. "EN")',
        'umum.bahasa_nama_id' => 'Tombol bahasa Indonesia di menu HP (mis. "Indonesia")',
        'umum.bahasa_nama_en' => 'Tombol bahasa Inggris di menu HP (mis. "English")',
        'umum.telp' => 'Awalan nomor telepon (footer & kartu WhatsApp)',
        'umum.sertifikat' => 'Awalan teks alternatif (alt) gambar sertifikat',
        'footer.tautan_cepat' => 'Judul kolom "Tautan Cepat" di footer',
        'footer.layanan' => 'Judul kolom "Layanan" di footer',
        'footer.kontak' => 'Judul kolom "Hubungi Kami" di footer',
        'beranda.gambar_1' => 'Tombol "Gambar 1" di jendela pratinjau sertifikat',
        'beranda.gambar_2' => 'Tombol "Gambar 2" di jendela pratinjau sertifikat',
        'blog.artikel' => 'Label tipe "Artikel" (kartu artikel terkait & halaman detail)',
        'blog.blog' => 'Label tipe "Blog" (kartu artikel terkait & halaman detail)',
        'blog.baca_selengkapnya' => 'Tautan "Baca selengkapnya" di kartu artikel terkait',
        'blog.kosong_judul' => 'Judul saat belum ada tulisan terbit',
        'blog.kosong_teks' => 'Penjelasan saat belum ada tulisan terbit',
        'blog.tidak_ditemukan_judul' => 'Judul saat pencarian/filter tidak menemukan tulisan',
        'blog.tidak_ditemukan_teks' => 'Penjelasan saat pencarian/filter tidak menemukan tulisan',
        'blog.hapus_filter' => 'Tombol "Hapus filter" di halaman Blog',
        'blog.navigasi_halaman' => 'Keterangan navigasi halaman (untuk pembaca layar)',
        'blog.sebelumnya' => 'Tombol "Sebelumnya" di paginasi Blog',
        'blog.berikutnya' => 'Tombol "Berikutnya" di paginasi Blog',
        'blog.halaman_nomor' => 'Keterangan nomor halaman (untuk pembaca layar)',
        'blog.halaman_ini_dari' => 'Teks "Halaman X dari Y" di bawah daftar tulisan',
        'blog.artikel_terkait' => 'Judul bagian "Artikel terkait" di detail tulisan',
        'blog.pratinjau' => 'Kata "Pratinjau" di banner pratinjau admin',
        'blog.pratinjau_teks' => 'Kalimat banner pratinjau admin',
        'blog.status' => 'Kata "Status" di banner pratinjau',
        'blog.ubah_di_admin' => 'Tautan "ubah di admin" di banner pratinjau',
        'blog.kembali' => 'Tautan "Kembali ke daftar tulisan" di detail tulisan',
        'blog.draf' => 'Status "Draf" di banner pratinjau',
        'blog.terjadwal' => 'Status "Terjadwal" di banner pratinjau',
        'blog.terbit' => 'Status "Terbit" di banner pratinjau',
        'layanan.kosong' => 'Pesan saat belum ada layanan tampil di halaman Layanan',
        'portofolio.kosong' => 'Pesan saat belum ada proyek terbit di halaman Portofolio',
        'portofolio.kembali' => 'Tautan "Kembali ke Portofolio" di halaman detail proyek',
        'galat.403_judul' => 'Judul halaman 403 (akses ditolak)',
        'galat.403_teks' => 'Penjelasan halaman 403',
        'galat.404_judul' => 'Judul halaman 404 (tidak ditemukan)',
        'galat.404_teks' => 'Penjelasan halaman 404',
        'galat.kembali' => 'Tombol "Kembali ke Beranda" di halaman galat',
    ];

    /**
     * Kunci baris di tabel settings untuk satu label.
     */
    public static function settingKey(string $key): string
    {
        return 'teks_'.str_replace('.', '_', $key);
    }

    /**
     * Kunci state form (tanpa titik) untuk halaman admin Teks Website.
     */
    public static function formKey(string $key): string
    {
        return str_replace('.', '_', $key);
    }

    /**
     * Kelompok label berdasarkan awalan kunci (umum, footer, beranda, blog).
     *
     * @return array<string, array<int, string>>
     */
    public static function groups(): array
    {
        $groups = [];

        foreach (array_keys(self::DEFAULTS) as $key) {
            [$group] = explode('.', $key, 2);
            $groups[$group][] = $key;
        }

        return $groups;
    }

    /**
     * Ambil teks dwibahasa sesuai bahasa aktif; ganti :placeholder.
     *
     * @param  array<string, string|int>  $replace
     */
    public static function get(string $key, array $replace = []): string
    {
        $bawaan = self::DEFAULTS[$key] ?? ['id' => $key, 'en' => $key];

        $nilai = Setting::text(self::settingKey($key));

        if (blank($nilai)) {
            $locale = app()->getLocale();
            $nilai = $bawaan[$locale] ?? $bawaan['id'];
        }

        foreach ($replace as $cari => $ganti) {
            $nilai = str_replace(':'.$cari, (string) $ganti, $nilai);
        }

        return $nilai;
    }

    /**
     * Nilai satu label untuk bahasa tertentu (dipakai halaman admin).
     *
     * @return array{id: string, en: string}
     */
    public static function values(string $key): array
    {
        $bawaan = self::DEFAULTS[$key] ?? ['id' => '', 'en' => ''];
        $nilai = Setting::get(self::settingKey($key));

        if (! is_array($nilai)) {
            return ['id' => $bawaan['id'], 'en' => $bawaan['en']];
        }

        return [
            'id' => (string) ($nilai['id'] ?? $bawaan['id']),
            'en' => (string) ($nilai['en'] ?? $bawaan['en']),
        ];
    }
}
