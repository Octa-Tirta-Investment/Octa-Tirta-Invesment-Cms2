# CMS Website PT. Octa Tirta Investment

Website perusahaan dengan dashboard admin untuk mengelola semua konten tanpa mengubah kode.

> Proyek CMS sudah jadi. Panduan ini untuk menjalankan di komputer (Windows) dan deploy ke cPanel.

## Teknologi
| Bagian | Pilihan |
|---|---|
| Backend | Laravel 13 (PHP 8.3+) |
| Admin | Filament 5 |
| Database | MySQL 8 / MariaDB 10.3+ |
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
| `docs/teks-website.md` | Daftar teks website dan menu admin pengubahnya |
| `docs/progress.md` | Catatan kemajuan tiap tahap |
| `docs/deploy.md` | Panduan deploy ke cPanel langkah demi langkah (backup, upload, uji, rollback) |
| `docs/deploy-railway.md` | Panduan deploy ke Railway (Dockerfile, start.sh, volume uploads, env, impor SQL) |
| `docs/prompt-opencode.md` | Prompt bertahap untuk OpenCode |
| `AGENTS.md` | Aturan tetap untuk OpenCode |

## Struktur Proyek
```
octa-cms/
├── AGENTS.md
├── README.md
├── jalankan.bat          # menjalankan server lokal di Windows
├── docs/                 # dokumen proyek (termasuk prompt-opencode.md)
├── app/
│   ├── Filament/         # halaman admin
│   ├── Models/
│   └── Policies/
├── database/             # migrations, seeders
├── resources/views/      # halaman publik
├── public/uploads/       # file unggahan admin
└── routes/web.php
```

## Menjalankan di Komputer (Windows)

Yang dibutuhkan: **PHP 8.3+** (di komputer ini: `D:\tools\php83\php.exe`), Composer, dan
MySQL/MariaDB minimal **10.3** (misalnya lewat XAMPP atau Laragon). Node.js **tidak** dibutuhkan.

1. Nyalakan MySQL di XAMPP/Laragon.
2. Database memakai nama `octa_cms`. Jika database belum ada, buat database kosong `octa_cms`
   lewat phpMyAdmin, lalu jalankan **sekali saja** dari folder proyek:
   ```bat
   D:\tools\php83\php.exe artisan migrate --seed
   ```
   Jangan jalankan `migrate:fresh` atau `db:wipe` pada database yang sudah berisi data.
3. Klik dua kali **`jalankan.bat`**. Batch ini memakai `D:\tools\php83\php.exe`, memeriksa
   apakah MySQL sudah menyala (kalau belum, muncul pesan jelas), menjalankan server di
   `http://localhost:8000`, lalu membuka browser ke `http://localhost:8000/admin`.
   `jalankan.bat` **tidak** menjalankan migrate atau seed.

Jika ingin menjalankan manual (tanpa `jalankan.bat`):
```bat
D:\tools\php83\php.exe artisan serve --host=localhost --port=8000
```
Website: http://localhost:8000 · Admin: http://localhost:8000/admin

Untuk salinan baru di komputer lain, siapkan `.env` dari `.env.example` lalu isi:
```
APP_URL=http://localhost:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=octa_cms
DB_USERNAME=root
DB_PASSWORD=
ADMIN_EMAIL=admin@contoh.com
ADMIN_PASSWORD=ganti-password-kuat
```

## Daftar Menu Admin
Semua menu ada di `/admin`. Menu bertanda **(Super Admin)** hanya bisa dibuka Super Admin;
Editor hanya mengelola konten.

| Grup | Menu | Alamat | Isi |
|---|---|---|---|
| Atas | Dashboard | `/admin` | Jumlah mitra, orang, artikel terbit/draf, dan perubahan terakhir (Super Admin) |
| Perusahaan | Manajemen | `/admin/manajemen` | Orang di bagian Manajemen (tingkat, urutan, jabatan, tampil) |
| Perusahaan | Tim Ahli | `/admin/tim-ahli` | Orang di bagian Tim Ahli |
| Perusahaan | Bersertifikat | `/admin/bersertifikat` | Orang di bagian Bersertifikat |
| Perusahaan | Sertifikat | `/admin/sertifikat` | Sertifikat (judul, kategori, gambar, urutan) |
| Perusahaan | Data Orang | `/admin/data-orang` | Data induk orang (nama, foto, pendidikan, bio) |
| Perusahaan | Mitra | `/admin/mitra` | Logo, nama, tautan website, urutan mitra |
| Pengaturan | Menu **(Super Admin)** | `/admin/menu` | Label menu header/footer, tautan, submenu, urutan |
| Pengaturan | Umum & Kontak **(Super Admin)** | `/admin/pengaturan-umum` | Nama, logo, favicon, kontak, WhatsApp, YouTube, audio |
| Pengaturan | Teks Website **(Super Admin)** | `/admin/teks-website` | 45 label antarmuka dwibahasa |
| Pengaturan | Pengguna **(Super Admin)** | `/admin/pengguna` | Akun admin, peran, aktif/nonaktif, password |
| Pengaturan | Log Aktivitas **(Super Admin)** | `/admin/log` | Riwayat perubahan admin (hanya baca) |
| Konten | Halaman | `/admin/halaman` | Halaman bawaan & halaman baru, bagian-bagian halaman, meta SEO |
| Konten | Artikel & Blog | `/admin/artikel` | Tulisan artikel/blog, sampul, isi, status, jadwal terbit |
| Konten | Kategori | `/admin/kategori` | Kategori filter tulisan |
| Konten | Layanan | `/admin/layanan` | Layanan, poin fitur, gambar, tampil di footer |
| Konten | Portofolio | `/admin/portofolio` | Proyek, blok konten, galeri foto |

Semua modul konten memiliki filter **Sampah** (Pulihkan / Hapus permanen). Editor tidak bisa
menghapus permanen; hapus permanen hanya untuk Super Admin.

## Cara Memakai Admin
| Ingin | Langkah |
|---|---|
| Menambah mitra | Mitra > Tambah > nama dan logo > Simpan |
| Mengubah posisi mitra | Mitra > Urutkan > geser > selesai |
| Ganti foto/nama manajemen | Manajemen > Edit > ikon edit pada nama orang, atau menu Data Orang |
| Ganti jabatan | Manajemen > Edit > Jabatan |
| Pindah ke baris atas/bawah | Manajemen > tombol Naik tingkat / Turun tingkat |
| Menambah artikel/blog | Artikel & Blog > Tambah > pilih tipe > Terbit |
| Menulis artikel dan gambar di dalamnya | Artikel & Blog > Tambah/Ubah > editor isi (gambar lewat tombol lampirkan) |
| Mengatur halaman | Halaman > Ubah > Bagian halaman (Tambah bagian, Naik/Turun, Tampil) |
| Membuat halaman baru | Halaman > Tambah halaman > isi bagian Teks/Teks + Gambar > Terbitkan |
| Mengubah layanan | Layanan > Tambah/Ubah > poin fitur dan gambar |
| Mengubah proyek portofolio | Portofolio > Ubah proyek > Blok konten / Galeri |
| Mengubah kontak/logo | Umum & Kontak |
| Mengubah label tombol/pesan | Teks Website |
| Mengatur menu header/footer | Menu > Tambah/Ubah item |
| Mengelola akun admin | Pengguna (Super Admin) |
| Melihat riwayat perubahan | Log Aktivitas (Super Admin) |
| Mengganti password sendiri | Klik nama di kanan atas > Profil |
| Mengembalikan yang terhapus | Filter "Sampah" > Pulihkan |

## Deploy ke cPanel

> Panduan lengkap klik demi klik (termasuk backup, Opsi A/B document root, APP_KEY, dan rollback) ada di [`docs/deploy.md`](docs/deploy.md).

**Sebelum mulai:** backup seluruh `public_html` lama, dan pastikan PHP 8.3+ (menu *Select PHP Version* / *MultiPHP*) dengan ekstensi `intl`, `mbstring`, `pdo_mysql`, `fileinfo`, `gd`, `zip`.

1. Di komputer:
   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan filament:assets
   ```
2. Buat database dan user MySQL di cPanel.
3. Isi database: ekspor `.sql` dari database lokal lalu impor di phpMyAdmin. Seeder memakai media yang sudah tersedia di `public/uploads/legacy/` (ikut di repo), jadi tidak perlu folder `legacy/` terpisah. Akun admin ikut terbawa, jadi pakai password kuat sejak di lokal.
4. Unggah proyek (termasuk `vendor/` dan `public/uploads/`, tanpa `node_modules/`, `.git/`) ke `/home/USER/octa-cms`.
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
| Gagal unggah gambar/video | Atur `upload_max_filesize = 64M`, `post_max_size = 80M`, `memory_limit = 512M` di PHP cPanel |
| Admin tanpa tampilan/CSS | Jalankan `php artisan filament:assets` lalu unggah `public/css`, `public/js`, `public/fonts` |
| 403 saat login admin di server | Pastikan model User mengizinkan akses panel di production (`FilamentUser`) |
