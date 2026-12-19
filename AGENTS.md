# Aturan Proyek: CMS Octa Tirta

## Konteks
Mengubah website statis PT. Octa Tirta Investment menjadi Laravel + panel admin, di-deploy ke Railway (live di https://octatirtainvestment.com). Website statis lama ada di repo terpisah `Octa-Tirta-Investment/Octatirtainvestment` (GitHub Pages); media runtime hasil migrasinya ada di `public/uploads/legacy/`. Pemiliknya bukan programmer: tulis dalam Bahasa Indonesia yang sederhana.

Sumber kebenaran, dari yang paling kuat: `docs/keputusan.md`, lalu data/berkas di proyek ini (termasuk media `public/uploads/legacy/` untuk konten dan tampilan lama), lalu `docs/` lainnya. Jika bertentangan, sebutkan dan tanyakan.

## Alur Kerja Setiap Tahap
1. Baca `docs/progress.md` (jika ada) dan dokumen yang disebut di prompt.
2. Tulis rencana singkat: langkah dan file yang akan dibuat/diubah. **Tunggu saya membalas "lanjut"** sebelum mengubah file.
3. Kerjakan hanya tahap itu.
4. Verifikasi dengan menjalankan tes dan mencoba fiturnya. Jangan menulis "selesai" untuk hal yang belum dijalankan.
5. Perbarui `docs/progress.md`, lalu lapor dan berhenti.

Jika perbaikan yang sama gagal dua kali, berhenti dan jelaskan pilihannya.

## Stack
- PHP 8.3+, Laravel 13, Filament 5, MySQL/MariaDB.
- Cek dokumentasi versi yang terpasang (Laravel Boost jika tersedia) sebelum memakai API Filament atau Livewire. Jangan menebak sintaks versi lama.
- Jangan menambah paket tanpa menyebut alasannya.
- Server tidak punya Node.js, Redis, atau queue worker. `QUEUE_CONNECTION=sync`.

## Aturan Wajib
1. **Jangan mengubah desain publik.** Pertahankan HTML, CSS, dan JS hasil migrasi dari website lama.
2. **Jangan mengarang konten.** Teks, nama, jabatan, dan gambar hanya dari data website lama atau `docs/keputusan.md`.
3. Jangan menghapus atau mengubah isi media lama di `public/uploads/legacy/`; folder `legacy/` sumber sudah tidak disimpan di repo.
4. Teks konten tidak ditulis langsung di Blade; ambil dari database.
5. Semua label admin berbahasa Indonesia.
6. Kolom dwibahasa: JSON `{"id","en"}` dengan fallback ke `id`.
7. Unggahan memakai disk `uploads` (visibility public), tidak memakai `storage:link`. Root: `env('UPLOADS_ROOT', public_path('uploads'))`.
8. Batas unggah: gambar JPG/PNG/WebP 50 MB, video MP4 20 MB, audio MP3/M4A/MPEG 10 MB. Server PHP perlu `upload_max_filesize=64M`, `post_max_size=80M`, dan folder sementara yang bisa ditulis (`upload_tmp_dir`/`sys_temp_dir`, diatur di `jalankan.bat` ke `storage/app/php-tmp` dan di php.ini lokal; tanpa itu di Windows folder sementara jadi `C:\WINDOWS` dan semua unggahan gagal). Tolak SVG dan PHP dari form admin (SVG lama hanya disalin seeder). Nama file acak. Gambar diperkecil maks lebar 1920 px. Foto orang langsung diunggah (tanpa potong paksa); alat potong hanya opsional lewat `ImageUpload::cropped()`.
9. Sanitasi HTML dari editor saat ditampilkan.
10. Hak akses diterapkan lewat Policy, bukan hanya menyembunyikan menu.
11. Model `User` mengimplementasikan `FilamentUser`; akun nonaktif ditolak.
12. Tes wajib lolos di **SQLite in-memory** dan **MariaDB/MySQL** (`phpunit.mariadb.xml`, database terpisah `octa_cms_test`). Pengaman di `tests/TestCase.php` menghentikan tes jika database bukan `:memory:` atau tidak berakhiran `_test`. Jangan menjalankan `migrate:fresh`, `db:wipe`, atau menghapus data pada database kerja (`octa_cms`) tanpa izin.
13. Seeder tidak boleh menimpa data yang sudah diubah admin.
14. Jangan commit `.env` atau menulis password di kode.

## Perintah
```bash
php artisan serve
php artisan migrate --seed
php artisan config:clear
php artisan test
vendor/bin/phpunit -c phpunit.mariadb.xml
./vendor/bin/pint
```

## Format Laporan di Akhir Tahap
1. Yang sudah dibuat.
2. Cara saya mengeceknya (URL dan langkah klik).
3. Hasil `php artisan test`.
4. Yang belum selesai, asumsi, atau pertanyaan.
