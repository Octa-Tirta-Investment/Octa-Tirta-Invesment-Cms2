# CMS Website PT. Octa Tirta Investment

Website perusahaan dengan dashboard admin untuk mengelola semua konten tanpa mengubah kode.

> Perintah di bawah berlaku **setelah proyek dibangun** dengan `prompt-opencode.md`.

## Teknologi
| Bagian | Pilihan |
|---|---|
| Backend | Laravel 13 (PHP 8.3+) |
| Admin | Filament 5 |
| Database | MySQL 8 / MariaDB 10.6+ |
| Tampilan publik | Blade + CSS/JS website lama |
| Hosting | cPanel / shared hosting |

## Dokumen
| File | Isi |
|---|---|
| `docs/prd.md` | Kebutuhan produk dan temuan website lama |
| `docs/scope.md` | Batas pekerjaan dan tahapan |
| `docs/design-brief.md` | Warna, tata letak, prinsip UX |
| `docs/user-flow.md` | Alur admin dan pengunjung |
| `docs/database.md` | Struktur database dan data awal |
| `prompt-opencode.md` | Prompt bertahap untuk OpenCode |
| `AGENTS.md` | Aturan tetap untuk OpenCode |

## Struktur Proyek
```
octa-cms/
├── AGENTS.md
├── README.md
├── docs/
├── legacy/               # salinan website lama (jangan diubah)
├── app/
│   ├── Filament/         # halaman admin
│   ├── Models/
│   └── Policies/
├── database/             # migrations, seeders
├── resources/views/      # halaman publik
├── public/uploads/       # file unggahan admin
└── routes/web.php
```

## Instalasi di Komputer (Windows)
Butuh PHP 8.3+, Composer, Node.js LTS, MySQL (misalnya lewat Laragon). Cek dengan `php -v`.

```bash
composer install
npm install && npm run build
copy .env.example .env
php artisan key:generate
```

Atur `.env`:
```
APP_URL=http://localhost:8000
DB_DATABASE=octa_cms
DB_USERNAME=root
DB_PASSWORD=
ADMIN_EMAIL=admin@contoh.com
ADMIN_PASSWORD=ganti-password-kuat
```

```bash
php artisan migrate --seed
php artisan serve
```
Website: http://localhost:8000 · Admin: http://localhost:8000/admin

## Cara Memakai Admin
| Ingin | Langkah |
|---|---|
| Menambah mitra | Mitra > Tambah > nama dan logo > Simpan |
| Mengubah posisi mitra | Mitra > Urutkan > geser > selesai |
| Ganti foto/nama manajemen | Manajemen > Edit > ikon edit pada nama orang, atau menu Data Orang |
| Ganti jabatan | Manajemen > Edit > Jabatan |
| Pindah ke baris atas/bawah | Manajemen > tombol Naik tingkat / Turun tingkat |
| Menambah artikel/blog | Artikel & Blog > Tambah > pilih tipe > Terbit |
| Ubah teks halaman | Halaman > pilih halaman > pilih bagian |
| Ubah kontak/logo | Umum & Kontak |
| Mengembalikan yang terhapus | Filter "Sampah" > Pulihkan |

## Deploy ke cPanel

**Sebelum mulai:** backup seluruh `public_html` lama, dan pastikan PHP 8.3+ (menu *Select PHP Version* / *MultiPHP*) dengan ekstensi `intl`, `mbstring`, `pdo_mysql`, `fileinfo`, `gd`, `zip`.

1. Di komputer:
   ```bash
   composer install --no-dev --optimize-autoloader
   npm run build
   php artisan filament:assets
   ```
2. Buat database dan user MySQL di cPanel.
3. Isi database: ekspor `.sql` dari database lokal lalu impor di phpMyAdmin. Jangan menjalankan seeder di server, karena butuh folder `legacy/`. Akun admin ikut terbawa, jadi pakai password kuat sejak di lokal.
4. Unggah proyek (termasuk `vendor/` dan `public/uploads/`, tanpa `node_modules/`, `legacy/`, `.git/`) ke `/home/USER/octa-cms`.
5. Arahkan website:
   - **Jika document root bisa diubah:** arahkan ke `/home/USER/octa-cms/public`.
   - **Jika tidak:** pindahkan isi `public/` ke `public_html/`, lalu di `public_html/index.php` sesuaikan path ke `../octa-cms/...` dan tambahkan `$app->usePublicPath(__DIR__);` sebelum request ditangani. Di `.env` isi `UPLOADS_ROOT=/home/USER/public_html/uploads` agar unggahan tetap masuk ke folder yang benar walau konfigurasi di-cache lewat Terminal.
6. **Hapus `index.html` dan file `.html` lama** dari document root. Jika tertinggal, halaman lama yang tampil.
7. Buat `.env` di server:
   ```
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://octatirtainvestment.com
   QUEUE_CONNECTION=sync
   ```
   Isi juga `APP_KEY`, database, dan SMTP email dari cPanel.
8. Pastikan `storage/`, `bootstrap/cache/`, dan folder `uploads/` bisa ditulis.
9. Jika ada Terminal: `php artisan optimize`.
10. Login, ganti password admin, dan uji semua halaman.

## Backup
Rutin (misalnya mingguan): ekspor database, salin folder `uploads/`, simpan `.env` di tempat aman.

## Masalah Umum
| Gejala | Penyebab / solusi |
|---|---|
| Error 500 | Cek `storage/logs/laravel.log`, versi PHP, izin folder, `APP_KEY` |
| Website lama masih muncul | `index.html` lama belum dihapus, atau cache browser |
| Gambar tidak tampil | Cek `APP_URL` dan lokasi folder `uploads` |
| Gagal unggah video | Naikkan `upload_max_filesize` dan `post_max_size` di PHP cPanel |
| Admin tanpa tampilan/CSS | Jalankan `php artisan filament:assets` lalu unggah `public/css`, `public/js`, `public/fonts` |
| 403 saat login admin di server | Pastikan model User mengizinkan akses panel di production (`FilamentUser`) |
